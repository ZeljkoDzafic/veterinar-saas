<?php

namespace Tests\Feature\Reporting;

use App\Domain\Reporting\Statutory\StatutoryReportBuilder;
use App\Domain\Reporting\Statutory\StatutoryTemplateRegistry;
use App\Filament\Practice\Pages\StatutoryReports;
use App\Models\Organization;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\PortFixtures;
use Tests\TestCase;

class StatutoryXlsxTest extends TestCase
{
    use PortFixtures;

    #[Test]
    public function xlsxIsAZipWithTheNoticeAndNeverAFormula(): void
    {
        $template = app(StatutoryTemplateRegistry::class)->all()['internal-summary'];
        $table = ['template' => $template, 'columns' => ['metric', 'value'], 'rows' => [['=HYPERLINK("http://x")', '1']], 'official' => false];

        $xlsx = app(StatutoryReportBuilder::class)->toXlsx($table, ['Pokazatelj', 'Vrijednost'], 'NEPOTVRĐENO');
        $this->assertStringStartsWith('PK', $xlsx);

        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $xlsx);
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $strings = (string) $zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($path);

        $this->assertStringNotContainsString('<f>', $sheet, 'no formula cells');
        $this->assertStringContainsString('NEPOTVRĐENO', $sheet.$strings);
        $this->assertStringContainsString('HYPERLINK', $sheet.$strings);
    }

    #[Test]
    public function pageIsForAdminsAndVetsAndExportIsAudited(): void
    {
        $org = $this->makeOrg('Obrasci');
        $make = function (string $role) use ($org): User {
            $user = $this->makeUser($role.'@example.test');
            DB::table('user_organizations')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'is_default' => true, 'joined_at' => now()]);
            $roleId = DB::table('roles')->where('key', $role)->value('id') ?? DB::table('roles')->insertGetId(['key' => $role, 'name' => $role, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('user_roles')->insert(['user_id' => $user->id, 'organization_id' => $org->id, 'role_id' => $roleId]);

            return $user;
        };
        Filament::setCurrentPanel(Filament::getPanel('practice'));
        app(TenantContext::class)->setTenant($org);

        $this->actingAs($make('reception'));
        $this->assertFalse(StatutoryReports::canAccess());

        $this->actingAs($make('org_admin'));
        $this->assertTrue(StatutoryReports::canAccess());

        Livewire::test(StatutoryReports::class)->assertSee('NEPOTVRĐENO')->call('export', 'xlsx')->assertFileDownloaded();
        $this->assertSame(1, DB::table('audit_logs')->where('event_type', 'statutory_report.exported')->count());
    }
}
