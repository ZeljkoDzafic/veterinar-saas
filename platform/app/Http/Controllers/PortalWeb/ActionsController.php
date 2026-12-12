<?php

namespace App\Http\Controllers\PortalWeb;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\AppointmentController;
use App\Http\Controllers\Portal\BookingController;
use App\Http\Controllers\Portal\ConsentController;
use App\Http\Controllers\Portal\FavoritesController;
use App\Http\Controllers\Portal\LostPetController;
use App\Http\Controllers\Portal\OwnerExtrasController;
use App\Http\Controllers\Portal\PetProfileController;
use App\Http\Controllers\Portal\RecordsController;
use App\Models\Owner;
use App\Support\Portal\PortalApiBridge;
use App\Support\Portal\PortalResult;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * State-changing and download actions of the owner web portal (spec 007). All writes go through the
 * portal API controllers (OwnerBookingService for appointments), which hold the business rules and
 * the audit events; CSRF protection comes from the web middleware group.
 */
class ActionsController extends Controller
{
    public function __construct(private readonly PortalApiBridge $api) {}

    public function book(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'animal_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'starts_at' => ['required', 'date'],
            'practitioner_id' => ['nullable', 'integer'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $this->api->call($this->owner($request), BookingController::class, 'store', input: array_filter($v, fn ($x) => $x !== null && $x !== ''), verb: 'POST');

        return $this->done($result, 'portal.appointments', __('portal_web.appointments.booked'));
    }

    public function cancel(Request $request, string $id): RedirectResponse
    {
        $result = $this->api->call($this->owner($request), AppointmentController::class, 'cancel', [$id], ['reason' => 'owner_web'], 'POST');

        return $this->done($result, 'portal.appointments', __('portal_web.appointments.cancelled'));
    }

    public function ics(Request $request, string $id): Response
    {
        $result = $this->api->call($this->owner($request), AppointmentController::class, 'ics', [$id]);
        abort_if($result->response === null, 404);

        return $result->response;
    }

    public function download(Request $request, string $id): Response|RedirectResponse
    {
        $result = $this->api->call($this->owner($request), OwnerExtrasController::class, 'downloadDocument', [$id]);
        if ($result->response === null || $result->status >= 400) {
            return back()->withErrors(['document' => __('owner_portal.file_missing')]);
        }

        return $result->response;
    }

    public function read(Request $request, string $id): RedirectResponse
    {
        $this->api->call($this->owner($request), OwnerExtrasController::class, 'markRead', [$id], verb: 'POST');

        return redirect()->route('portal.notifications');
    }

    public function revokeConsent(Request $request, string $id): RedirectResponse
    {
        $result = $this->api->call($this->owner($request), ConsentController::class, 'revoke', [$id], verb: 'POST');

        return $this->done($result, 'portal.consents', __('portal_web.consents.revoked'));
    }

    public function marketing(Request $request, string $purpose): RedirectResponse
    {
        $owner = $this->owner($request);
        $grant = $request->boolean('grant');
        if ($grant) {
            $notice = collect($this->api->call($owner, ConsentController::class, 'marketing')->rows())->firstWhere('purpose', $purpose);
            abort_if($notice === null, 404);
            $result = $this->api->call($owner, ConsentController::class, 'grantMarketing', [$purpose], ['notice_version' => $notice['notice_version']], 'POST');
        } else {
            $result = $this->api->call($owner, ConsentController::class, 'revokeMarketing', [$purpose], verb: 'POST');
        }

        return $this->done($result, 'portal.consents', __('portal_web.consents.saved'));
    }

    public function export(Request $request): Response
    {
        $result = $this->api->call($this->owner($request), RecordsController::class, 'export');
        $body = json_encode($result->json['data'] ?? [], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '{}';

        return response($body, 200, [
            'Content-Type' => 'application/json; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="moj-veterinar-podaci-'.now()->format('Ymd').'.json"',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    public function favorite(Request $request): RedirectResponse
    {
        $v = $request->validate(['practice' => ['required', 'string', 'max:120']]);
        $result = $this->api->call($this->owner($request), FavoritesController::class, 'store', input: $v, verb: 'POST');

        return $this->done($result, 'portal.favorites', __('portal_web.favorites.added'));
    }

    public function unfavorite(Request $request, string $id): RedirectResponse
    {
        $result = $this->api->call($this->owner($request), FavoritesController::class, 'destroy', [$id], verb: 'DELETE');

        return $this->done($result, 'portal.favorites', __('portal_web.favorites.removed'));
    }

    public function reportLost(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'animal_id' => ['required', 'integer'],
            'last_seen_area' => ['nullable', 'string', 'max:160'],
            'last_seen_at' => ['nullable', 'date', 'before_or_equal:now'],
            'description' => ['nullable', 'string', 'max:1000'],
            'show_animal_name' => ['nullable', 'boolean'],
        ]);
        $result = $this->api->call($this->owner($request), LostPetController::class, 'store', input: array_filter($v, fn ($x) => $x !== null && $x !== ''), verb: 'POST');

        return $this->done($result, 'portal.lost', __('portal_web.lost.reported'));
    }

    public function resolveLost(Request $request, string $id): RedirectResponse
    {
        $v = $request->validate(['status' => ['required', 'in:found,closed']]);
        $result = $this->api->call($this->owner($request), LostPetController::class, 'resolve', [$id], $v, 'POST');

        return $this->done($result, 'portal.lost', __('portal_web.lost.resolved'));
    }

    public function profile(Request $request, string $id): RedirectResponse
    {
        $owner = $this->owner($request);
        $action = $request->string('action')->toString();
        $result = match ($action) {
            'enable' => $this->api->call($owner, PetProfileController::class, 'update', [$id], ['show_name' => $request->boolean('show_name'), 'show_microchip' => $request->boolean('show_microchip')], 'PUT'),
            'rotate' => $this->api->call($owner, PetProfileController::class, 'rotate', [$id], verb: 'POST'),
            'disable' => $this->api->call($owner, PetProfileController::class, 'destroy', [$id], verb: 'DELETE'),
            default => abort(422),
        };

        return $this->done($result, 'portal.pet', __('portal_web.pet.qr_saved'), ['id' => $id]);
    }

    /** @param  array<string, mixed>  $params */
    private function done(PortalResult $result, string $route, string $success, array $params = []): RedirectResponse
    {
        if ($result->ok()) {
            return redirect()->route($route, $params)->with('status', $success);
        }

        return back()->withInput()->withErrors(['action' => $result->firstError() ?? __('portal_web.error')]);
    }

    private function owner(Request $request): Owner
    {
        $owner = $request->user();
        abort_unless($owner instanceof Owner, 403);

        return $owner;
    }
}
