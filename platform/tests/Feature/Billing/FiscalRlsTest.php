<?php

namespace Tests\Feature\Billing;

use App\Models\Organization;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\UsesRlsRole;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * Fiskalne tabele: FORCE RLS + politika po organizaciji; pod ulogom aplikacije organizacija A ne vidi, ne mijenja ni ne upisuje redove organizacije B.
 */
class FiscalRlsTest extends TestCase
{
    use PortFixtures;
    use UsesRlsRole;

    /** @return array<string, array{string}> */
    public static function tables(): array
    {
        return ['fiscal_settings' => ['fiscal_settings'], 'fiscal_outbox' => ['fiscal_outbox'], 'fiscal_receipts' => ['fiscal_receipts'], 'fiscal_item_codes' => ['fiscal_item_codes']];
    }

    #[Test]
    #[DataProvider('tables')]
    public function rlsIsForcedAndIsolatesOrganizations(string $table): void
    {
        $a = $this->makeOrg('Fiskal A');
        $b = $this->makeOrg('Fiskal B');

        $rowA = $this->seedRow($table, $a);
        $rowB = $this->seedRow($table, $b);

        $flags = DB::selectOne('SELECT relrowsecurity, relforcerowsecurity FROM pg_class WHERE relname = ?', [$table]);
        $this->assertTrue((bool) $flags->relrowsecurity);
        $this->assertTrue((bool) $flags->relforcerowsecurity);

        $this->actAsAppRole();

        $this->setDbContext(null);
        $this->assertSame(0, (int) DB::scalar("SELECT count(*) FROM {$table}"), 'Bez konteksta nema redova (fail-closed).');

        $this->setDbContext($a->id);
        $this->assertSame([$rowA], array_map('intval', array_column(DB::select("SELECT id FROM {$table}"), 'id')));
        $this->assertSame(0, DB::delete("DELETE FROM {$table} WHERE id = ?", [$rowB]), 'Tudji red se ne moze obrisati.');
        $this->assertSame(0, DB::update("UPDATE {$table} SET organization_id = organization_id WHERE id = ?", [$rowB]), 'Tudji red se ne moze mijenjati.');

        // Upis u tudju organizaciju je zabranjen (WITH CHECK).
        $this->expectException(QueryException::class);
        $this->seedRow($table, $b, false);
    }

    private function seedRow(string $table, Organization $org, bool $asOwner = true): int
    {
        $work = function () use ($table, $org): int {
            $owner = $this->makeOwner($org, Str::lower(Str::random(8)).'@example.test');
            $invoice = DB::table('invoices')->insertGetId([
                'organization_id' => $org->id, 'owner_id' => $owner->id, 'invoice_number' => 'INV-'.Str::random(6), 'type' => 'standard', 'status' => 'issued',
                'issue_date' => '2026-12-10', 'due_date' => '2026-12-24', 'total' => 10, 'line_items' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
            ]);

            return match ($table) {
                'fiscal_settings' => (int) DB::table($table)->insertGetId(['organization_id' => $org->id]),
                'fiscal_item_codes' => (int) DB::table($table)->insertGetId(['organization_id' => $org->id]),
                'fiscal_outbox' => $this->outbox($org, $invoice),
                'fiscal_receipts' => (int) DB::table($table)->insertGetId([
                    'organization_id' => $org->id, 'invoice_id' => $invoice, 'outbox_id' => $this->outbox($org, $invoice), 'jurisdiction' => 'ba-srp', 'kind' => 'sale',
                    'request_id' => Str::random(32), 'fiscal_number' => 'N-'.Str::random(8),
                ]),
                default => throw new \InvalidArgumentException($table),
            };
        };

        return $asOwner ? $this->asOwner($work) : $work();
    }

    private function outbox(Organization $org, int $invoice): int
    {
        return (int) DB::table('fiscal_outbox')->insertGetId([
            'organization_id' => $org->id, 'invoice_id' => $invoice, 'kind' => 'sale', 'idempotency_key' => $invoice.':sale:'.Str::random(6),
            'request_id' => str_replace('-', '', (string) Str::uuid()), 'status' => 'pending', 'payload' => json_encode(['kind' => 'sale']),
        ]);
    }
}
