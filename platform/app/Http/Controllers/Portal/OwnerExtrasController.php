<?php

namespace App\Http\Controllers\Portal;

use App\Models\Animal;
use App\Models\Appointment;
use App\Models\Deworming;
use App\Models\Document;
use App\Models\HerdHealthEvent;
use App\Models\Notification;
use App\Models\OwnerDevice;
use App\Models\ReproductiveEvent;
use App\Models\Vaccination;
use App\Models\VitalSign;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Ostalo sto vlasnik vidi: termini, dokumenti, podsjetnici, tezina, tretmani, obavjestenja, uredjaji za push. */
class OwnerExtrasController extends PortalController
{
    private const LIMIT = 200;

    private const DOC_DISKS = ['documents', 'local'];

    public function appointments(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Appointment> $rows */
        $rows = Appointment::query()->with(['service', 'practitioner', 'animal'])
            ->when($request->boolean('upcoming'), fn ($q) => $q->where('starts_at', '>=', now()))
            ->orderBy('starts_at', $request->boolean('upcoming') ? 'asc' : 'desc')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (Appointment $a) => [
            'id' => $a->id,
            'status' => $a->status,
            'starts_at' => $a->starts_at,
            'ends_at' => $a->ends_at,
            'animal' => $a->animal?->name,
            'service' => $a->service?->name,
            'practitioner' => $a->practitioner?->getFullName(),
        ])->values()]);
    }

    public function weights(Request $request, string $animalId): JsonResponse
    {
        $this->owner($request);
        $animal = Animal::query()->findOrFail($animalId);

        /** @var Collection<int, VitalSign> $rows */
        $rows = VitalSign::query()->where('animal_id', $animal->id)->whereNotNull('weight_kg')
            ->orderByDesc('recorded_at')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (VitalSign $v) => [
            'recorded_at' => $v->recorded_at, 'weight_kg' => $v->weight_kg,
        ])->values()]);
    }

    public function dewormings(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Deworming> $rows */
        $rows = Deworming::query()->with('animal')->orderByDesc('administered_at')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (Deworming $d) => [
            'id' => $d->id,
            'animal' => $d->animal?->name,
            'product_name' => $d->product_name,
            'administered_at' => $d->administered_at,
            'next_due_at' => $d->next_due_at?->toDateString(),
        ])->values()]);
    }

    public function documents(Request $request): JsonResponse
    {
        $this->owner($request);

        /** @var Collection<int, Document> $rows */
        $rows = Document::query()->orderByDesc('created_at')->limit(self::LIMIT)->get();

        return response()->json(['data' => $rows->map(fn (Document $d) => [
            'id' => $d->id,
            'type' => $d->type,
            'name' => $d->original_filename,
            'mime_type' => $d->mime_type,
            'size' => $d->file_size,
            'created_at' => $d->created_at,
        ])->values()]);
    }

    public function downloadDocument(Request $request, string $id): StreamedResponse|JsonResponse
    {
        $owner = $this->owner($request);
        // RLS: samo dokument vidljiv vlasniku (visibility=owner, status=ready, vlastiti owner_id).
        $doc = Document::query()->findOrFail($id);
        abort_unless(in_array($doc->storage_disk, self::DOC_DISKS, true), 404);

        $disk = Storage::disk($doc->storage_disk);
        if (! $disk->exists($doc->storage_path)) {
            return response()->json(['message' => __('owner_portal.file_missing')], 404);
        }

        $this->audit($owner, 'portal.document_downloaded', ['document_id' => $doc->id]);

        return $disk->download($doc->storage_path, $doc->original_filename);
    }

    /** Podsjetnici: vakcinacije, dehelmintizacije ljubimaca i rokovi stada, te ocekivana teljenja. */
    public function reminders(Request $request): JsonResponse
    {
        $this->owner($request);
        $horizon = now()->addDays(min(max($request->integer('days', 60), 1), 365))->toDateString();
        /** @var list<array{kind: string, subject: string|null, title: string|null, due_at: string}> $items */
        $items = [];

        foreach (Vaccination::query()->with(['vaccine', 'animal'])->whereNotNull('next_due_at')->where('next_due_at', '<=', $horizon)->get() as $v) {
            $items[] = ['kind' => 'pet_vaccination', 'subject' => $v->animal?->name, 'title' => $v->vaccine?->getLocalizedName(), 'due_at' => $v->next_due_at->toDateString()];
        }
        foreach (Deworming::query()->with('animal')->whereNotNull('next_due_at')->where('next_due_at', '<=', $horizon)->get() as $d) {
            $items[] = ['kind' => 'pet_deworming', 'subject' => $d->animal?->name, 'title' => $d->product_name, 'due_at' => $d->next_due_at->toDateString()];
        }
        foreach (HerdHealthEvent::query()->with('herd')->whereNotNull('next_due_at')->where('next_due_at', '<=', $horizon)->get() as $e) {
            $items[] = ['kind' => 'herd_'.$e->event_type, 'subject' => $e->herd?->name, 'title' => $e->title, 'due_at' => $e->next_due_at->toDateString()];
        }
        foreach (ReproductiveEvent::query()->with('herdAnimal')->whereNotNull('expected_calving_date')->where('expected_calving_date', '<=', $horizon)
            ->where('expected_calving_date', '>=', now()->subDays(14)->toDateString())->get() as $r) {
            $items[] = ['kind' => 'expected_calving', 'subject' => $r->herdAnimal?->ear_tag, 'title' => null, 'due_at' => $r->expected_calving_date->toDateString()];
        }

        $today = now()->toDateString();

        return response()->json(['data' => collect($items)->sortBy('due_at')->map(fn ($i) => $i + ['overdue' => $i['due_at'] < $today])->values()]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        $locale = $owner->preferred_language ?: (string) config('app.locale');

        /** @var Collection<int, Notification> $rows */
        $rows = Notification::query()->where('channel', 'database')->orderByDesc('created_at')->limit(100)->get();

        return response()->json(['data' => $rows->map(fn (Notification $n) => [
            'id' => $n->id,
            'type' => $n->type,
            'title' => __('owner_portal.notifications.lab_result_ready.title', [], $locale),
            'body' => __('owner_portal.notifications.lab_result_ready.body', ['code' => $n->data['sample_code'] ?? ''], $locale),
            'data' => ['sample_id' => $n->data['sample_id'] ?? null],
            'read_at' => $n->read_at,
            'created_at' => $n->created_at,
        ])->values()]);
    }

    public function markRead(Request $request, string $id): JsonResponse
    {
        $this->owner($request);
        $n = Notification::query()->findOrFail($id);
        $n->forceFill(['read_at' => now()])->save();

        return response()->json(['read' => true]);
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $owner = $this->owner($request);
        if (! config('push.enabled')) {
            return response()->json(['code' => 'push_disabled'], 404);
        }
        /** @var array{token: string, platform: string} $data */
        $data = $request->validate([
            'token' => ['required', 'string', 'min:20', 'max:4096'],
            'platform' => ['required', 'in:android,ios,web'],
        ]);

        OwnerDevice::query()->updateOrCreate(
            ['owner_id' => $owner->id, 'token_hash' => hash('sha256', $data['token'])],
            ['organization_id' => $owner->organization_id, 'platform' => $data['platform'], 'token' => $data['token'], 'last_seen_at' => now()],
        );
        $this->audit($owner, 'portal.push_device_registered', ['platform' => $data['platform']]);

        return response()->json(['registered' => true], 201);
    }

    public function unregisterDevice(Request $request): Response
    {
        $owner = $this->owner($request);
        $data = $request->validate(['token' => ['required', 'string', 'min:20', 'max:4096']]);
        OwnerDevice::query()->where('owner_id', $owner->id)->where('token_hash', hash('sha256', $data['token']))->delete();

        return response()->noContent();
    }
}
