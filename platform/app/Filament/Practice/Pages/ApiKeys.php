<?php

namespace App\Filament\Practice\Pages;

use App\Domain\Integration\ApiKeyService;
use App\Filament\Support\HidesWarehouseNavigation;
use App\Models\ApiKey;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use App\Support\Tenancy\TenantScope;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

/**
 * API pristup ambulante: izdavanje, rotacija i opoziv ključeva. Tajna se prikazuje JEDNOM (u
 * svojstvu stranice, nikad u bazi ni audit-u). Dostupno samo administratorima ambulante.
 * Ambulanta se uzima iz tekućeg konteksta panela (TenantContext); kad sigurnosna grana uvede
 * tenant iz članstva, ovo ostaje ispravno jer čita istu apstrakciju.
 */
class ApiKeys extends Page
{
    use HidesWarehouseNavigation;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'Dokumenti i komunikacija';

    protected static ?int $navigationSort = 90;

    protected string $view = 'filament.practice.pages.api-keys';

    protected static ?string $slug = 'api-pristup';

    public string $name = '';

    /** @var list<string> */
    public array $scopes = [ApiKeyService::SCOPE_PRACTICE];

    public int $lifetimeDays = ApiKeyService::DEFAULT_LIFETIME_DAYS;

    public ?string $newSecret = null;

    public static function getNavigationLabel(): string
    {
        return __('api.keys_nav');
    }

    public function getTitle(): string
    {
        return __('api.keys_title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();
        $organizationId = app(TenantContext::class)->getTenantId();

        if (! $user instanceof User || $organizationId === null) {
            return false;
        }

        return collect(['org_admin'])->contains(fn (string $role) => $user->hasRoleInOrganization($role, (int) $organizationId));
    }

    /** @return Collection<int, ApiKey> */
    public function keys(): Collection
    {
        return ApiKey::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $this->organizationId())
            ->orderByDesc('id')->get();
    }

    public function issue(ApiKeyService $service): void
    {
        $result = $service->issue($this->organizationId(), $this->name, $this->scopes, auth()->id(), $this->lifetimeDays);
        $this->newSecret = $result['secret'];
        $this->name = '';
    }

    public function rotate(int $id, ApiKeyService $service): void
    {
        $this->newSecret = $service->rotate($this->find($id), auth()->id())['secret'];
    }

    public function revoke(int $id, ApiKeyService $service): void
    {
        $service->revoke($this->find($id), auth()->id());
    }

    private function find(int $id): ApiKey
    {
        return ApiKey::query()->withoutGlobalScope(TenantScope::class)
            ->where('organization_id', $this->organizationId())->findOrFail($id);
    }

    private function organizationId(): int
    {
        $id = app(TenantContext::class)->getTenantId();

        abort_if($id === null, 403);

        return (int) $id;
    }
}
