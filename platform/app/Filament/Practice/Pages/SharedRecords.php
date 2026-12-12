<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Consent\ConsentSharingService;
use App\Domain\Consent\SharedRecordReader;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Pages\Page;

/**
 * E-03: records that OTHER practices' owners shared with this practice (active, unexpired,
 * addressed to it). Access is for the clinical roles of the RECIPIENT practice (policy); every
 * read goes through SharedRecordReader, which re-checks the consent and audits in both practices.
 */
class SharedRecords extends Page
{
    use HidesWarehouseNavigation;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-share';

    protected static string | \UnitEnum | null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 92;

    protected string $view = 'filament.practice.pages.shared-records';

    protected static ?string $slug = 'podijeljeni-kartoni';

    /** @var array<string, mixed>|null */
    public ?array $opened = null;

    public static function getNavigationLabel(): string
    {
        return __('shared.nav');
    }

    public function getTitle(): string
    {
        return __('shared.nav');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->getTenantId();
        if (! $user instanceof User || $organizationId === null) {
            return false;
        }

        return collect(['org_admin', 'veterinarian'])->contains(fn (string $r) => $user->hasRoleInOrganization($r, (int) $organizationId));
    }

    /** @return list<array{source_organization_id: int, animal_id: int, categories: list<string>, expires_at: string}> */
    public function shares(): array
    {
        return app(ConsentSharingService::class)->sharedWith((int) app(TenantContext::class)->getTenantId());
    }

    /** @param list<string> $categories */
    public function open(int $source, int $animalId, array $categories): void
    {
        abort_unless(self::canAccess(), 403);
        $this->opened = app(SharedRecordReader::class)->read((int) app(TenantContext::class)->getTenantId(), $source, $animalId, $categories, auth()->id());
    }
}
