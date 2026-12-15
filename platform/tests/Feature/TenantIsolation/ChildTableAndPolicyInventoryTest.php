<?php

namespace Tests\Feature\TenantIsolation;

use App\Models\Organization;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\TenantRowFactory;
use Tests\TestCase;

/**
 * B-04 inventory: EVERY table in the public schema must be classified. A new table that is in
 * no bucket fails this test, which forces the author to decide how it is isolated (and to add it
 * to the suite) instead of silently shipping an unprotected table.
 */
class ChildTableAndPolicyInventoryTest extends TestCase
{
    use UsesRlsRole;

    /** Tables without organization_id whose access follows a parent row: child => [fk, parent]. */
    public const CHILDREN = [
        'owner_locales' => ['owner_id', 'owners'],
        'animal_locales' => ['animal_id', 'animals'],
        'practitioner_locales' => ['practitioner_id', 'practitioners'],
        'room_locales' => ['room_id', 'rooms'],
        'service_locales' => ['service_id', 'services'],
        'service_resources' => ['service_id', 'services'],
        'directory_listing_locales' => ['directory_listing_id', 'directory_listings'],
        'marketplace_item_locales' => ['marketplace_item_id', 'marketplace_items'],
        'consent_audit_log' => ['consent_id', 'consents'],
        'animal_identities' => ['animal_id', 'animals'],
        'owner_animal' => ['owner_id', 'owners'],
        'document_shares' => ['document_id', 'documents'],
        'review_helpful_votes' => ['review_id', 'reviews'],
    ];

    /** Identity/tenancy tables with dedicated policies, proven in DbRoleAndPolicyTest/PanelAndAuthUnderRlsTest. */
    private const IDENTITY = ['organizations', 'users']; // user_organizations/user_roles carry organization_id: generic suite

    /** Global read-only catalogs: SELECT for all, writes only in platform scope. */
    private const CATALOGS = ['species', 'breeds', 'vaccines', 'roles'];

    /** Global public-directory tables (no organization_id): public SELECT of active/claimed profiles only, all else platform scope (spec 006). */
    private const DIRECTORY_GLOBAL = ['directory_profiles', 'directory_claim_requests', 'directory_correction_requests'];

    /** No tenant data by construction (reference data, framework/auth infrastructure). */
    private const NO_TENANT_DATA = ['countries', 'geo_countries', 'geo_regions', 'geo_cities', 'withdrawal_rule_catalogues', 'migrations', 'personal_access_tokens', 'password_reset_tokens', 'owner_account_requests', 'channel_webhook_events', 'mail_rotation_stats', 'payment_webhook_events'];

    /** @return array<string, array{string}> */
    public static function children(): array
    {
        return array_map(fn ($c) => [$c], array_combine(array_keys(self::CHILDREN), array_keys(self::CHILDREN)));
    }

    #[Test]
    public function everyTableIsClassified(): void
    {
        $tenant = require __DIR__.'/tenant-tables.php';
        $known = array_merge($tenant, array_keys(self::CHILDREN), self::IDENTITY, self::CATALOGS, self::DIRECTORY_GLOBAL, self::NO_TENANT_DATA);

        $unclassified = array_values(array_diff(TenantRowFactory::tables(), $known));

        $this->assertSame([], $unclassified, 'New table(s) with no isolation classification: '.implode(', ', $unclassified)
            .'. Add RLS + a policy and put the table in tenant-tables.php, CHILDREN, IDENTITY, CATALOGS or NO_TENANT_DATA.');
    }

    #[Test]
    public function noTableIsClassifiedTwiceOrStale(): void
    {
        $tenant = require __DIR__.'/tenant-tables.php';
        $all = array_merge($tenant, array_keys(self::CHILDREN), self::IDENTITY, self::CATALOGS, self::DIRECTORY_GLOBAL, self::NO_TENANT_DATA);

        $this->assertSame([], array_values(array_diff_assoc($all, array_unique($all))), 'table listed in two buckets');
        $this->assertSame([], array_values(array_diff($all, TenantRowFactory::tables())), 'classified table no longer exists');
    }

    #[Test]
    public function everyNonExemptTableHasForcedRlsAndAPolicy(): void
    {
        $tenant = require __DIR__.'/tenant-tables.php';
        $protected = array_merge($tenant, array_keys(self::CHILDREN), self::IDENTITY, self::CATALOGS, self::DIRECTORY_GLOBAL);

        foreach ($protected as $table) {
            $row = DB::selectOne('select relrowsecurity as rls, relforcerowsecurity as forced, (select count(*) from pg_policies p where p.tablename = c.relname) as policies from pg_class c where oid = ?::regclass', ['public.'.$table]);
            $this->assertTrue($row->rls && $row->forced, "{$table}: RLS must be enabled and forced");
            $this->assertGreaterThan(0, $row->policies, "{$table}: RLS without a policy");
        }
    }

    #[Test]
    public function exemptTablesCarryNoTenantReferenceColumns(): void
    {
        foreach (self::NO_TENANT_DATA as $table) {
            $columns = array_map(fn ($c) => $c['column_name'], TenantRowFactory::columns($table));
            $this->assertSame([], array_values(array_intersect($columns, ['organization_id', 'owner_id', 'animal_id'])), "{$table} looks tenant-bound but is exempt");
        }
    }

    #[Test]
    #[DataProvider('children')]
    public function childRowsFollowTheirParentsOrganization(string $child): void
    {
        [$fk, $parent] = self::CHILDREN[$child];
        $a = Organization::factory()->create()->id;
        $b = Organization::factory()->create()->id;

        $this->asOwnerWithoutFks(function () use ($child, $fk, $parent, $a, $b) {
            foreach ([$a, $b] as $org) {
                $parentId = TenantRowFactory::insert($parent, ['organization_id' => $org]);
                TenantRowFactory::insert($child, [$fk => $parentId]);
            }
        });
        $this->actAsAppRole();

        $this->setDbContext(null);
        $this->assertSame(0, DB::table($child)->count(), "{$child}: visible without tenant context");

        $this->setDbContext($a);
        $visible = DB::table($child)->count();
        $this->assertSame(1, $visible, "{$child}: tenant A must see exactly its own child row (saw {$visible})");

        $this->setDbContext($b);
        $this->assertSame(1, DB::table($child)->count(), "{$child}: tenant B must see exactly its own child row");
    }
}
