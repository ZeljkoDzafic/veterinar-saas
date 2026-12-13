<?php

namespace App\Console\Commands;

use App\Domain\Pets\LostPetPhotoService;
use App\Models\LostPetReport;
use App\Support\Tenancy\TenantRunner;
use Illuminate\Console\Command;

/**
 * TB-13: a lost pet photo is public only while its report is active and younger than `portal.lost_pets.public_days`.
 * This removes the stored image of every report that is closed, found or expired (and of every report when the feature is
 * switched off), so a photo never outlives its purpose. The report row itself is kept.
 */
class PurgeLostPetPhotos extends Command
{
    protected $signature = 'lost-pets:purge-photos';

    protected $description = 'Briše fotografije izgubljenih ljubimaca zatvorenih ili isteklih prijava.';

    public function handle(TenantRunner $runner, LostPetPhotoService $photos): int
    {
        $removed = 0;
        $cutoff = now()->subDays((int) config('portal.lost_pets.public_days', 60));
        $enabled = LostPetPhotoService::enabled();

        $runner->eachOrganization(function () use ($photos, $cutoff, $enabled, &$removed): void {
            LostPetReport::query()->whereNotNull('photo_path')
                ->when($enabled, fn ($q) => $q->where(fn ($w) => $w->where('status', '!=', 'active')->orWhere('created_at', '<', $cutoff)))
                ->orderBy('id')->each(function (LostPetReport $report) use ($photos, &$removed): void {
                    $photos->remove($report);
                    $removed++;
                });
        });

        $this->info(sprintf('Obrisano fotografija: %d.', $removed));

        return self::SUCCESS;
    }
}
