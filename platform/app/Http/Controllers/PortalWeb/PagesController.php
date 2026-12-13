<?php

namespace App\Http\Controllers\PortalWeb;

use App\Domain\Consent\ConsentSharingService;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\AppointmentController;
use App\Http\Controllers\Portal\BookingController;
use App\Http\Controllers\Portal\ChannelsController;
use App\Http\Controllers\Portal\ConsentController;
use App\Http\Controllers\Portal\DepositsPackagesController;
use App\Http\Controllers\Portal\FavoritesController;
use App\Http\Controllers\Portal\LivestockController;
use App\Http\Controllers\Portal\LostPetController;
use App\Http\Controllers\Portal\OwnerExtrasController;
use App\Http\Controllers\Portal\OwnerPetProfileController;
use App\Http\Controllers\Portal\PetProfileController;
use App\Http\Controllers\Portal\RecordsController;
use App\Http\Controllers\Portal\SamplesController;
use App\Models\Owner;
use App\Support\Portal\PortalApiBridge;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Read-only screens of the owner web portal (spec 007). Every screen is a thin view over the portal
 * API controllers (PortalApiBridge), so web and mobile show the same data under the same owner-scoped
 * RLS and the same audit events. The owner id never comes from the request.
 */
class PagesController extends Controller
{
    public function __construct(private readonly PortalApiBridge $api) {}

    public function home(Request $request): View
    {
        $owner = $this->owner($request);
        $ctx = view()->shared('portalCtx');

        $pets = (bool) $ctx['has_pets'] ? $this->api->call($owner, RecordsController::class, 'animals')->rows() : [];
        $farms = (bool) $ctx['has_farms'] ? $this->api->call($owner, LivestockController::class, 'farms')->rows() : [];
        $withdrawals = (bool) $ctx['has_farms'] ? $this->api->call($owner, LivestockController::class, 'withdrawals', input: ['active' => 1]) : null;
        $appointments = array_values(array_filter(
            $this->api->call($owner, AppointmentController::class, 'index', input: ['from' => now()->toIso8601String()])->rows(),
            fn (array $a) => in_array($a['status'] ?? '', ['requested', 'confirmed'], true),
        ));
        usort($appointments, fn (array $a, array $b) => strcmp((string) $a['starts_at'], (string) $b['starts_at']));
        $reminders = $this->api->call($owner, OwnerExtrasController::class, 'reminders', input: ['days' => 30])->rows();
        $notifications = $this->api->call($owner, OwnerExtrasController::class, 'notifications')->rows();
        $samples = $this->api->call($owner, SamplesController::class, 'index')->rows();

        return view('portal.home', [
            'pets' => $pets,
            'farms' => $farms,
            'withdrawals' => $withdrawals?->rows() ?? [],
            'appointments' => array_slice($appointments, 0, 3),
            'reminders' => array_slice($reminders, 0, 5),
            'unread' => count(array_filter($notifications, fn (array $n) => ($n['read_at'] ?? null) === null)),
            'samples' => array_slice($samples, 0, 3),
        ]);
    }

    public function pets(Request $request): View
    {
        return view('portal.pets', ['pets' => $this->api->call($this->owner($request), RecordsController::class, 'animals')->rows()]);
    }

    public function pet(Request $request, string $id): View
    {
        $owner = $this->owner($request);
        $pet = $this->api->call($owner, RecordsController::class, 'animal', [$id])->item();
        $animalId = (int) $id;

        $own = fn (array $rows): array => array_values(array_filter($rows, fn (array $r) => (int) ($r['animal_id'] ?? 0) === $animalId));
        $records = $this->api->call($owner, RecordsController::class, 'animalRecords', [$id])->item();

        return view('portal.pet', [
            'pet' => $pet,
            'vaccinations' => $own($this->api->call($owner, RecordsController::class, 'vaccinations')->rows()),
            'dewormings' => $own($this->api->call($owner, OwnerExtrasController::class, 'dewormings')->rows()),
            'medications' => $own($this->api->call($owner, RecordsController::class, 'medications')->rows()),
            'encounters' => $records['encounters'] ?? [],
            'profile' => $this->api->call($owner, PetProfileController::class, 'show', [$id])->item(),
            'ownerProfile' => $this->api->call($owner, OwnerPetProfileController::class, 'show', [$id])->item(),
        ]);
    }

    public function record(Request $request, string $id): View
    {
        return view('portal.record', ['record' => $this->api->call($this->owner($request), RecordsController::class, 'clinicalRecord', [$id])->item()]);
    }

    public function health(Request $request): View
    {
        $owner = $this->owner($request);

        return view('portal.health', [
            'vaccinations' => $this->api->call($owner, RecordsController::class, 'vaccinations')->rows(),
            'dewormings' => $this->api->call($owner, OwnerExtrasController::class, 'dewormings')->rows(),
            'medications' => $this->api->call($owner, RecordsController::class, 'medications')->rows(),
            'labResults' => $this->api->call($owner, RecordsController::class, 'labResults')->rows(),
        ]);
    }

    public function farms(Request $request): View
    {
        return view('portal.farms', ['farms' => $this->api->call($this->owner($request), LivestockController::class, 'farms')->rows()]);
    }

    public function farm(Request $request, string $id): View
    {
        $owner = $this->owner($request);
        $farms = $this->api->call($owner, LivestockController::class, 'farms')->rows();
        $farm = collect($farms)->first(fn (array $f) => (string) $f['id'] === $id);
        abort_if($farm === null, 404);

        $herdFilter = $request->filled('herd') ? ['herd_id' => $request->integer('herd')] : [];
        $withdrawals = array_values(array_filter(
            $this->api->call($owner, LivestockController::class, 'withdrawals')->rows(),
            fn (array $w) => (string) ($w['farm_id'] ?? '') === $id,
        ));

        return view('portal.farm', [
            'farm' => $farm,
            'animals' => $this->api->call($owner, LivestockController::class, 'animals', [$id], $herdFilter)->rows(),
            'events' => $this->api->call($owner, LivestockController::class, 'healthEvents', [$id])->rows(),
            'repro' => $this->api->call($owner, LivestockController::class, 'reproductiveEvents', [$id])->rows(),
            'withdrawals' => $withdrawals,
            'herd' => $request->integer('herd') ?: null,
        ]);
    }

    public function withdrawals(Request $request): View
    {
        $owner = $this->owner($request);
        $result = $this->api->call($owner, LivestockController::class, 'withdrawals', input: ['active' => $request->boolean('all') ? 0 : 1]);

        return view('portal.withdrawals', [
            'rows' => $result->rows(),
            'disclaimer' => $result->json['disclaimer'] ?? __('owner_portal.withdrawal_disclaimer'),
            'all' => $request->boolean('all'),
            'farms' => collect($this->api->call($owner, LivestockController::class, 'farms')->rows())->pluck('name', 'id')->all(),
        ]);
    }

    public function samples(Request $request): View
    {
        $owner = $this->owner($request);

        return view('portal.samples', [
            'samples' => $this->api->call($owner, SamplesController::class, 'index', input: $request->filled('status') ? ['status' => $request->string('status')->toString()] : [])->rows(),
            'status' => $request->string('status')->toString(),
        ]);
    }

    public function sample(Request $request, string $id): View
    {
        return view('portal.sample', ['sample' => $this->api->call($this->owner($request), SamplesController::class, 'show', [$id])->item()]);
    }

    public function appointments(Request $request): View
    {
        $rows = $this->api->call($this->owner($request), AppointmentController::class, 'index')->rows();
        $now = now()->toIso8601String();
        $upcoming = array_values(array_filter($rows, fn (array $a) => in_array($a['status'], ['requested', 'confirmed'], true) && strcmp((string) $a['starts_at'], $now) >= 0));
        usort($upcoming, fn (array $a, array $b) => strcmp((string) $a['starts_at'], (string) $b['starts_at']));
        $past = array_values(array_filter($rows, fn (array $a) => ! in_array($a, $upcoming, true)));

        return view('portal.appointments', [
            'upcoming' => $upcoming,
            'past' => $past,
            'minHours' => (int) config('portal.appointments.cancel_min_hours', 2),
        ]);
    }

    /** Booking wizard without JavaScript: animal + service + date in the query string, slots as POST buttons. */
    public function bookingForm(Request $request): View
    {
        $owner = $this->owner($request);
        $animals = $this->api->call($owner, RecordsController::class, 'animals')->rows();
        $services = $this->api->call($owner, BookingController::class, 'services')->rows();
        $practitioners = $this->api->call($owner, BookingController::class, 'practitioners')->rows();

        $slots = [];
        $error = null;
        $serviceId = $request->integer('service');
        $date = $request->string('date')->toString() ?: now()->addDay()->toDateString();
        if ($serviceId > 0 && $request->filled('animal')) {
            $result = $this->api->call($owner, BookingController::class, 'slots', input: array_filter([
                'service_id' => $serviceId,
                'date_from' => $date,
                'date_to' => $date,
                'practitioner_id' => $request->filled('practitioner') ? $request->integer('practitioner') : null,
            ], static fn (mixed $v): bool => (bool) $v));
            $slots = $result->rows();
            $error = $result->ok() ? null : $result->firstError();
        }

        return view('portal.booking', [
            'animals' => $animals,
            'services' => $services,
            'practitioners' => $practitioners,
            'slots' => $slots,
            'error' => $error,
            'chosen' => ['animal' => $request->integer('animal') ?: null, 'service' => $serviceId ?: null, 'date' => $date, 'practitioner' => $request->integer('practitioner') ?: null],
        ]);
    }

    public function documents(Request $request): View
    {
        return view('portal.documents', ['documents' => $this->api->call($this->owner($request), OwnerExtrasController::class, 'documents')->rows()]);
    }

    /** E-02: vlastiti depoziti i paketi (samo čitanje + status); 404 dok funkcija nije uključena. */
    public function depositsPackages(Request $request): View
    {
        $owner = $this->owner($request);

        return view('portal.deposits', [
            'deposits' => $this->api->call($owner, DepositsPackagesController::class, 'deposits')->rows(),
            'packages' => $this->api->call($owner, DepositsPackagesController::class, 'packages')->rows(),
        ]);
    }

    public function reminders(Request $request): View
    {
        $days = min(max($request->integer('days', 90), 7), 365);

        return view('portal.reminders', [
            'reminders' => $this->api->call($this->owner($request), OwnerExtrasController::class, 'reminders', input: ['days' => $days])->rows(),
            'days' => $days,
        ]);
    }

    public function notifications(Request $request): View
    {
        return view('portal.notifications', ['notifications' => $this->api->call($this->owner($request), OwnerExtrasController::class, 'notifications')->rows()]);
    }

    public function consents(Request $request): View
    {
        $owner = $this->owner($request);

        return view('portal.consents', [
            'consents' => $this->api->call($owner, ConsentController::class, 'index')->rows(),
            'marketing' => $this->api->call($owner, ConsentController::class, 'marketing')->rows(),
            'requests' => $this->api->call($owner, ConsentController::class, 'dataSharingRequests')->rows(),
            // W-16: the sharing form
            'pets' => $this->api->call($owner, RecordsController::class, 'animals')->rows(),
            'categories' => ConsentSharingService::CATEGORIES,
            'purposes' => ConsentSharingService::PURPOSES,
            'maxDays' => ConsentSharingService::MAX_DAYS,
        ]);
    }

    /** C-12: link / unlink chat channels (one-time deep link is flashed once, never stored in a page). */
    public function channels(Request $request): View
    {
        return view('portal.channels', ['channels' => $this->api->call($this->owner($request), ChannelsController::class, 'index')->rows()]);
    }

    public function favorites(Request $request): View
    {
        return view('portal.favorites', ['favorites' => $this->api->call($this->owner($request), FavoritesController::class, 'index')->rows()]);
    }

    public function lost(Request $request): View
    {
        $owner = $this->owner($request);

        return view('portal.lost', [
            'reports' => $this->api->call($owner, LostPetController::class, 'index')->rows(),
            'pets' => $this->api->call($owner, RecordsController::class, 'animals')->rows(),
        ]);
    }

    public function more(): View
    {
        return view('portal.more');
    }

    public function data(): View
    {
        return view('portal.data');
    }

    private function owner(Request $request): Owner
    {
        $owner = $request->user();
        abort_unless($owner instanceof Owner, 403);

        return $owner;
    }
}
