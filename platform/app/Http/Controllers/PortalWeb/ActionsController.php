<?php

namespace App\Http\Controllers\PortalWeb;

use App\Domain\Consent\ConsentSharingService;
use App\Domain\Pets\OwnerPetProfileService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\AppointmentController;
use App\Http\Controllers\Portal\BookingController;
use App\Http\Controllers\Portal\ChannelsController;
use App\Http\Controllers\Portal\ConsentController;
use App\Http\Controllers\Portal\FavoritesController;
use App\Http\Controllers\Portal\LostPetController;
use App\Http\Controllers\Portal\OwnerExtrasController;
use App\Http\Controllers\Portal\OwnerPetProfileController;
use App\Http\Controllers\Portal\PetProfileController;
use App\Http\Controllers\Portal\RecordsController;
use App\Models\Owner;
use App\Support\Portal\Fmt;
use App\Support\Portal\PortalApiBridge;
use App\Support\Portal\PortalResult;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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

        $message = __('portal_web.appointments.booked');
        $booked = $result->item();
        if (is_array($booked['deposit'] ?? null)) {
            $message .= ' '.__('deposits.booking.booked_deposit', ['amount' => $booked['deposit']['amount'], 'currency' => $booked['deposit']['currency'], 'when' => Fmt::dateTime($booked['deposit']['due_at'])]);
        } elseif (($booked['package_session_used'] ?? false) === true) {
            $message .= ' '.__('deposits.booking.booked_package');
        }

        return $this->done($result, 'portal.appointments', $message);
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

    /** W-16: share one animal's record with another practice (time-limited, revocable). */
    public function shareRecord(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'animal_id' => ['required', 'integer'],
            'recipient_practice' => ['required', 'string', 'max:120'],
            'categories' => ['required', 'array', 'min:1'],
            'categories.*' => ['string', Rule::in(ConsentSharingService::CATEGORIES)],
            'purpose' => ['required', Rule::in(ConsentSharingService::PURPOSES)],
            'days' => ['required', 'integer', 'min:1', 'max:'.ConsentSharingService::MAX_DAYS],
        ]);
        $animalId = (string) $v['animal_id'];
        unset($v['animal_id']);

        try {
            $result = $this->api->call($this->owner($request), ConsentController::class, 'shareRecord', [$animalId], $v, 'POST');
        } catch (HttpExceptionInterface|ModelNotFoundException) {
            // a practice that is not in the directory is a 422, a foreign animal a 404: both are a form error, not an error page
            return back()->withInput()->withErrors(['action' => __('portal_web.consents.share_unavailable')]);
        }

        return $this->done($result, 'portal.consents', __('portal_web.consents.shared'));
    }

    public function linkChannel(Request $request, string $channel): RedirectResponse
    {
        $result = $this->api->call($this->owner($request), ChannelsController::class, 'link', [$channel], verb: 'POST');
        if (! $result->ok()) {
            return back()->withErrors(['action' => $result->message ?? __('messaging.owner.unavailable')]);
        }

        // Flash only (one request): the one-time link is not kept anywhere else.
        return redirect()->route('portal.channels')->with('channel_link', ['channel' => $channel, 'deep_link' => (string) ($result->item()['deep_link'] ?? ''), 'expires_at' => (string) ($result->item()['expires_at'] ?? '')]);
    }

    public function unlinkChannel(Request $request, string $channel): RedirectResponse
    {
        $result = $this->api->call($this->owner($request), ChannelsController::class, 'unlink', [$channel], verb: 'DELETE');

        return $this->done($result, 'portal.channels', __('messaging.owner.unlinked'));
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

    /** TB-13: the photo upload is a real multipart request, so the controller is called directly (the bridge carries no files). */
    public function lostPhoto(Request $request, string $id): RedirectResponse
    {
        $owner = $this->owner($request);
        $request->validate(['photo' => ['required', 'file', 'max:'.(int) ceil((int) config('portal.lost_pets.photo_max_bytes', 4 * 1024 * 1024) / 1024)]]);
        $request->setUserResolver(fn () => $owner);
        $response = app(LostPetController::class)->photo($request, $id);

        return $response->getStatusCode() === 200
            ? redirect()->route('portal.lost')->with('status', __('portal_web.lost_photo.saved'))
            : back()->withErrors(['action' => (string) ($response->getData(true)['message'] ?? __('portal_web.error'))]);
    }

    public function removeLostPhoto(Request $request, string $id): RedirectResponse
    {
        $owner = $this->owner($request);
        $request->setUserResolver(fn () => $owner);
        app(LostPetController::class)->removePhoto($request, $id);

        return redirect()->route('portal.lost')->with('status', __('portal_web.lost_photo.removed'));
    }

    public function resolveLost(Request $request, string $id): RedirectResponse
    {
        $v = $request->validate(['status' => ['required', 'in:found,closed']]);
        $result = $this->api->call($this->owner($request), LostPetController::class, 'resolve', [$id], $v, 'POST');

        return $this->done($result, 'portal.lost', __('portal_web.lost.resolved'));
    }

    /** TB-14: the owner's own part of the pet profile (nickname, notes, contact preferences); the practice's fields are not on the form. */
    public function ownerProfile(Request $request, string $id): RedirectResponse
    {
        $v = $request->validate([
            'display_name' => ['nullable', 'string', 'max:80'],
            'owner_notes' => ['nullable', 'string', 'max:1000'],
            'channel' => ['required', Rule::in(OwnerPetProfileService::CHANNELS)],
            'reminders' => ['nullable', 'boolean'],
        ]);
        $result = $this->api->call($this->owner($request), OwnerPetProfileController::class, 'update', [$id], [
            'display_name' => $v['display_name'] ?? null,
            'owner_notes' => $v['owner_notes'] ?? null,
            'contact_preferences' => ['channel' => $v['channel'], 'reminders' => $request->boolean('reminders')],
        ], 'PUT');

        return $this->done($result, 'portal.pet', __('owner_pet.saved'), ['id' => $id]);
    }

    /** The upload is a real multipart request, so the controller is called directly (the bridge carries no files). */
    public function ownerPhoto(Request $request, string $id): RedirectResponse
    {
        $owner = $this->owner($request);
        $request->validate(['photo' => ['nullable', 'file', 'max:'.(int) ceil((int) config('portal.pet_photo.max_bytes', 4 * 1024 * 1024) / 1024)]]);
        $request->setUserResolver(fn () => $owner);
        $controller = app(OwnerPetProfileController::class);

        if ($request->hasFile('photo')) {
            $response = $controller->storePhoto($request, $id);
            $message = __('owner_pet.photo_saved');
        } elseif ($request->boolean('remove')) {
            $response = $controller->removePhoto($request, $id);
            $message = __('owner_pet.photo_removed');
        } else {
            return back()->withErrors(['action' => __('owner_pet.photo.invalid')]);
        }

        return $response->getStatusCode() === 200
            ? redirect()->route('portal.pet', ['id' => $id])->with('status', $message)
            : back()->withErrors(['action' => (string) ($response->getData(true)['message'] ?? __('portal_web.error'))]);
    }

    public function ownerPhotoShow(Request $request, string $id): Response
    {
        $owner = $this->owner($request);
        $request->setUserResolver(fn () => $owner);

        return app(OwnerPetProfileController::class)->photo($request, $id);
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
