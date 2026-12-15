<?php

namespace Tests\Feature\Billing;

use App\Domain\Billing\Fiscalization\Ofs\FiscalAdvanceGuard;
use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxProcessor;
use App\Domain\Billing\Fiscalization\Ofs\FiscalOutboxService;
use App\Domain\Billing\Fiscalization\Ofs\FiscalRouting;
use App\Jobs\ProcessFiscalOutbox;
use App\Models\FiscalOutbox;
use App\Models\FiscalReceipt;
use App\Models\FiscalSetting;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\Owner;
use App\Models\Payment;
use App\Models\User;
use App\Support\Fiscal\Dto\FiscalProfile;
use App\Support\Fiscal\Exceptions\FiscalConfigurationException;
use App\Support\Fiscal\FiscalOperatingMode;
use App\Support\Fiscal\FiscalTransport;
use App\Support\Fiscal\FiscalUrl;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Feature\Billing\Support\FakeOfsDevice;
use Tests\Support\PortFixtures;
use Tests\TestCase;

/**
 * OFS (Republika Srpska): outbox tok, ishodi i greske. Bez mreze: lazni uredjaj prema javnoj
 * dokumentaciji (FakeOfsDevice). NIKAD provjereno na stvarnom uredjaju ni sandboxu.
 */
class OfsFiscalizationTest extends TestCase
{
    use DatabaseTransactions;
    use PortFixtures;

    private const string CLIENT_NAME = 'Vlasnik Tajni Zlatko';

    private const string ORG_NAME = 'Ambulanta Privatna Ana';

    private FakeOfsDevice $device;

    private Organization $organization;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Cache::flush();
        config(['fiscalization.jurisdictions.rs.enabled' => true]);

        $this->device = new FakeOfsDevice;
        $this->device->install();

        DB::table('countries')->insertOrIgnore(['code' => 'BA', 'name_en' => 'Bosnia and Herzegovina']);
        $this->organization = $this->makeOrg(self::ORG_NAME);
        $this->organization->forceFill(['country_code' => 'BA', 'fiscalization_jurisdiction' => 'rs'])->save();
        app(TenantContext::class)->setTenant($this->organization);
        $this->user = $this->makeUser('ofs-'.Str::lower(Str::random(6)).'@example.test');
    }

    // ---------------------------------------------------------------- uspjeh

    public function testSuccessfulSaleIsSentThroughTheOutboxAndStored(): void
    {
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);

        // Naplata ne zove uredjaj: samo upisuje red (posao se dispecuje poslije commit-a).
        $this->assertSame([], $this->device->paths);
        $this->assertSame('issued', $this->fresh($invoice)->status, 'required: ceka fiskalizaciju');

        $this->processAll();

        $this->assertSame(
            ['GET /api/attention', 'GET /api/status', 'POST /api/invoices'],
            $this->device->paths,
        );

        $post = $this->device->posts[0];
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $post['request_id']);
        /** @var array<string, mixed> $body */
        $body = $post['body'];
        /** @var array<string, mixed> $req */
        $req = $body['invoiceRequest'];
        $this->assertSame('Normal', $req['invoiceType']);
        $this->assertSame('Sale', $req['transactionType']);
        $this->assertEquals([['amount' => 180.0, 'paymentType' => 'Cash']], $req['payment']);
        $this->assertFalse($body['print']);
        $this->assertTrue($body['renderReceiptImage']);
        $this->assertSame('Slip', $body['receiptLayout']);
        $this->assertSame('Png', $body['receiptImageFormat']);

        $fresh = $this->fresh($invoice);
        $this->assertSame('paid', $fresh->status);
        $this->assertSame('TESTDEVI-TESTDEVI-101', $fresh->fiscal_number);
        $this->assertTrue(($fresh->fiscal_number !== null));
        $this->assertSame('ba-srp', $fresh->fiscalization_response['jurisdiction'] ?? null);

        $receipt = $this->receipts($invoice)[0];
        $this->assertSame('TESTDEVI-TESTDEVI-101', $receipt->fiscal_number);
        $this->assertSame('SIGNATURE-BASE64', $receipt->signature);
        $this->assertStringContainsString('TEST101', (string) $receipt->verification_url);
        $this->assertSame('QR-BASE64', $receipt->qr_code);
        $this->assertSame('F', $receipt->tax_items[0]['label']);
        $this->assertSame('UE5HLUlNQUdF', $receipt->image);
        $this->assertNotNull($receipt->issued_at);
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);

        // journal se nikad ne cuva.
        $this->assertStringNotContainsString('JOURNAL-MUST-NEVER-BE-STORED', (string) json_encode(DB::table('fiscal_receipts')->get()));
    }

    public function testQueueJobProcessesTheOutboxRow(): void
    {
        // Dispecovanje je afterCommit (zahtjev je u transakciji, ResolveTenant), pa se u testu
        // unutar transakcije ne okida; ovdje se provjerava sam posao (handle) nad redom.
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $entry = $this->outbox($invoice);

        (new ProcessFiscalOutbox($entry->id, $entry->organization_id))->handle(app(FiscalOutboxProcessor::class));

        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->assertCount(1, $this->device->posts);
    }

    public function testOptionalModeDoesNotHoldThePaymentWhileTheDeviceIsDown(): void
    {
        $this->device->reachable = false;
        $invoice = $this->paidInvoice(FiscalOperatingMode::Optional);

        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->processAll();

        $this->assertSame(FiscalOutbox::PENDING, $this->outbox($invoice)->status);
        $this->assertSame('unreachable', $this->outbox($invoice)->last_error_class);
        $this->assertNull($this->fresh($invoice)->fiscal_number);

        $this->device->reachable = true;
        $this->travel(10)->minutes();
        $this->processAll();

        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertSame('TESTDEVI-TESTDEVI-101', $this->fresh($invoice)->fiscal_number);
    }

    // ------------------------------------------------------------- fail-closed

    public function testNothingIsSentWhileThePlatformSwitchIsOff(): void
    {
        config(['fiscalization.jurisdictions.rs.enabled' => false]);
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);

        $this->processAll();
        $this->artisan('fiscal:process')->expectsOutputToContain('enabled=false')->assertSuccessful();

        $this->assertSame([], $this->device->paths);
        $this->assertSame('issued', $this->fresh($invoice)->status);
        $this->assertSame('disabled', $this->outbox($invoice)->last_error_class);
        $this->assertSame(FiscalOutbox::PENDING, $this->outbox($invoice)->status);
    }

    public function testRequiredModeKeepsTheInvoiceUnissuedWhileTheDeviceIsUnavailable(): void
    {
        $this->device->reachable = false;
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertSame('issued', $this->fresh($invoice)->status);
        $this->assertSame(['GET /api/attention'], $this->device->paths, 'nista osim preflight-a nije poslato');
        $this->assertCount(0, $this->device->posts);
        $state = FiscalSetting::withoutTenantScope()->where('organization_id', $this->organization->id)->sole()->device_state;
        $this->assertSame('unreachable', $state['problem'] ?? null);
    }

    public function testSecureElementMissingAndPinRequiredBlockSendingAndPinIsNeverEntered(): void
    {
        foreach ([['1300', 'secure_element_missing'], ['1500', 'pin_required']] as [$code, $class]) {
            $this->device->gsc = [$code];
            $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
            $this->processAll();

            $this->assertSame($class, $this->outbox($invoice)->last_error_class);
            $this->assertCount(0, $this->device->posts);
        }

        $this->assertNotContains('POST /api/pin', $this->device->paths);
    }

    public function testUnknownTaxLabelAndMissingDefaultLabelAreRejectedWithoutSending(): void
    {
        $setting = $this->settingModel();
        $setting->forceFill(['default_tax_label' => 'X'])->save();
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertSame(FiscalOutbox::FAILED, $this->outbox($invoice)->status);
        $this->assertSame('unknown_tax_label', $this->outbox($invoice)->last_error_class);
        $this->assertCount(0, $this->device->posts);

        $setting->forceFill(['default_tax_label' => null])->save();
        $second = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertSame('missing_tax_label', $this->outbox($second)->last_error_class);
        $this->assertCount(0, $this->device->posts);
        $this->assertSame('issued', $this->fresh($second)->status);
    }

    public function testTaxLabelsComeOnlyFromTheDeviceStatusCyrillicIncluded(): void
    {
        $this->settingModel()->forceFill(['default_tax_label' => 'Ђ'])->save();
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        /** @var array<string, mixed> $req */
        $req = $this->device->posts[0]['body']['invoiceRequest'];
        $this->assertSame(['Ђ'], $req['items'][0]['labels']);
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertNull(config('fiscalization.jurisdictions.rs.tax_label'), 'poreska oznaka nije u konfiguraciji');
    }

    // ---------------------------------------------------- idempotencija i ishodi

    public function testRepeatedCollectionDoesNotCreateASecondRequestOrSecondFiscalReceipt(): void
    {
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $invoice->refresh()->recordPayment((float) $invoice->total, $this->user);
        $this->processAll();
        $this->artisan('fiscal:process')->assertSuccessful();

        $this->assertSame(1, FiscalOutbox::withoutTenantScope()->where('invoice_id', $invoice->id)->count());
        $this->assertCount(1, $this->device->posts);
        $this->assertCount(1, $this->receipts($invoice));
    }

    public function testUnknownOutcomeIsReconciledByRequestIdWithoutSendingTwice(): void
    {
        $this->device->postQueue = ['timeout_after'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $entry = $this->outbox($invoice);
        $this->assertSame(FiscalOutbox::NEEDS_RECONCILE, $entry->status);
        $this->assertSame('transport', $entry->last_error_class);
        $this->assertSame('issued', $this->fresh($invoice)->status);

        $this->travel(2)->minutes();
        $this->artisan('fiscal:reconcile')->assertSuccessful();

        $this->assertCount(1, $this->device->posts, 'ponovno slanje nije bilo');
        $this->assertContains('GET /api/invoices/request/'.$entry->request_id, $this->device->paths);
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->assertCount(1, $this->receipts($invoice));
    }

    public function testUnknownOutcomeWithEmptyLookupResendsWithTheSameRequestId(): void
    {
        $this->device->postQueue = ['lost'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();
        $this->assertSame(FiscalOutbox::NEEDS_RECONCILE, $this->outbox($invoice)->status);

        $this->travel(2)->minutes();
        $this->artisan('fiscal:reconcile')->assertSuccessful();

        $this->assertCount(2, $this->device->posts);
        $this->assertSame($this->device->posts[0]['request_id'], $this->device->posts[1]['request_id']);
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertCount(1, $this->receipts($invoice));
    }

    public function testEmptyLookupAfterTheWindowNeedsAHumanInsteadOfResending(): void
    {
        $this->device->postQueue = ['lost'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->travel(45)->minutes();
        $this->artisan('fiscal:reconcile')->expectsOutputToContain('ljudsku provjeru')->assertSuccessful();

        $this->assertCount(1, $this->device->posts);
        $this->assertSame(FiscalOutbox::NEEDS_RECONCILE, $this->outbox($invoice)->status);
        $this->assertSame('reconcile_window_expired', $this->outbox($invoice)->last_error_class);
    }

    public function testManualResendAfterHumanConfirmationRequeuesTheRow(): void
    {
        $this->device->postQueue = ['lost'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();
        $this->travel(45)->minutes();
        $this->artisan('fiscal:reconcile')->assertSuccessful();
        $entry = $this->outbox($invoice);
        $this->assertSame('reconcile_window_expired', $entry->last_error_class);

        $this->artisan('fiscal:reconcile', ['--resend' => $entry->id])->assertFailed();
        $this->artisan('fiscal:reconcile', ['--resend' => $entry->id, '--organization' => $this->organization->id])->assertSuccessful();
        $this->assertSame(FiscalOutbox::PENDING, $this->outbox($invoice)->status);

        $this->processAll();
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertCount(2, $this->device->posts);
    }

    public function testInconclusiveLookupNeverCausesAResend(): void
    {
        $this->device->postQueue = ['timeout_after'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->device->lookupFails = true;
        $this->travel(2)->minutes();
        $this->artisan('fiscal:reconcile')->assertSuccessful();

        $this->assertCount(1, $this->device->posts);
        $this->assertSame(FiscalOutbox::NEEDS_RECONCILE, $this->outbox($invoice)->status);
    }

    // -------------------------------------------------------- greske prije/poslije

    public function testErrorBeforeFiscalizationFailsWithoutReceiptAndWithoutAutomaticResend(): void
    {
        $this->device->postQueue = [['status' => 400]];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();
        $this->travel(1)->hour();
        $this->processAll();

        $this->assertSame(FiscalOutbox::FAILED, $this->outbox($invoice)->status);
        $this->assertSame('http_400', $this->outbox($invoice)->last_error_class);
        $this->assertCount(1, $this->device->posts);
        $this->assertCount(0, $this->receipts($invoice));
        $this->assertSame('issued', $this->fresh($invoice)->status);
        $this->assertNull($this->fresh($invoice)->fiscal_number);

        // Rucni "pokusaj ponovo" (akcija u panelu) ponovo stavlja zahtjev u red.
        $this->device->postQueue = [];
        $invoice->refresh()->recordPayment((float) $invoice->total, $this->user);
        $this->processAll();
        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status, (string) $this->outbox($invoice)->last_error_class);
    }

    public function testServerErrorBeforeFiscalizationIsRetriedWithBackoffThenGivesUp(): void
    {
        config(['fiscalization.jurisdictions.rs.outbox.max_post_attempts' => 2]);
        $this->device->postQueue = [['status' => 500], ['status' => 500]];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);

        $this->processAll();
        $entry = $this->outbox($invoice);
        $this->assertSame(FiscalOutbox::PENDING, $entry->status);
        $this->assertNotNull($entry->next_attempt_at);
        $this->assertTrue($entry->next_attempt_at->isFuture());

        $this->processAll();
        $this->assertCount(1, $this->device->posts, 'prije isteka backoff-a nema novog pokusaja');

        $this->travel(2)->minutes();
        $this->processAll();
        $this->assertSame(FiscalOutbox::FAILED, $this->outbox($invoice)->status);
        $this->assertSame('max_attempts', $this->outbox($invoice)->last_error_class);
        $this->assertCount(2, $this->device->posts);
    }

    public function testPrinterFailureAfterFiscalizationIsMarkedFiscalizedAndNeverRefiscalized(): void
    {
        $this->device->postQueue = ['print_error'];
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $receipt = $this->receipts($invoice)[0];
        $this->assertTrue($receipt->print_error);
        $this->assertTrue($receipt->hasImage(), 'ponovna stampa iz sacuvanog izgleda iz odgovora');
        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->assertSame('TESTDEVI-TESTDEVI-101', $this->fresh($invoice)->fiscal_number);

        $this->processAll();
        $this->artisan('fiscal:reconcile')->assertSuccessful();
        $this->assertCount(1, $this->device->posts);
    }

    // ---------------------------------------------------- refund / copy / training

    public function testRefundAndCopyReferenceTheFiscalReceiptNumberNotOurInvoiceNumber(): void
    {
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();
        $sale = $this->receipts($invoice)[0];

        $outbox = app(FiscalOutboxService::class);
        $setting = $this->settingModel();
        $refund = $outbox->enqueueRefund($invoice->refresh(), $setting);
        $copy = $outbox->enqueueCopy($invoice, $setting);
        $this->assertSame($refund->id, $outbox->enqueueRefund($invoice, $setting)->id, 'idempotentno');
        $this->processAll();

        $refundBody = $this->bodyFor($refund->request_id);
        $this->assertSame('Normal', $refundBody['invoiceType']);
        $this->assertSame('Refund', $refundBody['transactionType']);
        $this->assertSame($sale->fiscal_number, $refundBody['referentDocumentNumber']);
        $this->assertNotSame($invoice->id, $refundBody['referentDocumentNumber']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}[+-]\d\d:\d\d$/', $refundBody['referentDocumentDT']);
        $this->assertSame($sale->issued_at?->getTimestamp(), (new \DateTimeImmutable($refundBody['referentDocumentDT']))->getTimestamp());

        $copyBody = $this->bodyFor($copy->request_id);
        $this->assertSame('Copy', $copyBody['invoiceType']);
        $this->assertSame($sale->fiscal_number, $copyBody['referentDocumentNumber']);

        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice, 'refund')->status);
        $this->assertSame($sale->fiscal_number, $this->receipts($invoice, 'refund')[0]->referent_number);
        // Refundacija ne mijenja fiskalni trag prodaje na fakturi.
        $this->assertSame($sale->fiscal_number, $this->fresh($invoice)->fiscal_number);
    }

    public function testRefundWithoutAFiscalizedSaleIsRefused(): void
    {
        $invoice = $this->paidInvoice(FiscalOperatingMode::Optional);
        $this->expectException(\RuntimeException::class);
        app(FiscalOutboxService::class)->enqueueRefund($invoice, $this->settingModel());
    }

    public function testTrainingReceiptsAreSentAsTrainingAndNeverRecordedAsFiscalSales(): void
    {
        $this->settingModel()->forceFill(['training_mode' => true])->save();
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);

        $this->assertSame('paid', $this->fresh($invoice)->status, 'probni rad ne drzi naplatu');
        $this->processAll();

        /** @var array<string, mixed> $req */
        $req = $this->device->posts[0]['body']['invoiceRequest'];
        $this->assertSame('Training', $req['invoiceType']);
        $this->assertSame('Sale', $req['transactionType']);
        $this->assertNull($this->fresh($invoice)->fiscal_number);
        $this->assertSame('training', $this->receipts($invoice, 'training')[0]->kind->value);
    }

    public function testTrainingIsRefusedInProductionUnlessExplicitlyAllowed(): void
    {
        $this->settingModel()->forceFill(['training_mode' => true])->save();
        $this->app['env'] = 'production';

        try {
            $this->expectException(FiscalConfigurationException::class);
            $invoice = $this->makeIssuedInvoice();
            app(FiscalOutboxService::class)->enqueueSale($invoice, $this->settingModel());
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    // ------------------------------------------------------- transport i kljuc

    public function testCloudTransportSendsTheSerialHeaderAndHasNoDefaultUrl(): void
    {
        $setting = $this->settingModel();
        $setting->forceFill(['transport' => FiscalTransport::Cloud, 'base_url' => null])->save();
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertSame('config_invalid', $this->outbox($invoice)->last_error_class, 'OFS Cloud URL nije u dokumentaciji: nema zadane vrijednosti');
        $this->assertSame([], $this->device->paths);

        $setting->forceFill(['base_url' => 'https://cloud.test'])->save();
        $this->travel(10)->minutes();
        $this->processAll();

        $this->assertSame(FiscalOutbox::SENT, $this->outbox($invoice)->status);
        $this->assertTrue($this->device->requests[0]->hasHeader('X-Teron-SerialNumber', '01-0001-TESTSERIAL'));
    }

    public function testLocalTransportDoesNotSendTheCloudHeaderAndUsesBearer(): void
    {
        $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        foreach ($this->device->requests as $request) {
            $this->assertFalse($request->hasHeader('X-Teron-SerialNumber'));
            $this->assertTrue($request->hasHeader('Authorization', 'Bearer '.FakeOfsDevice::KEY));
        }
        $this->assertStringStartsWith('application/json', $this->device->requests[2]->header('Content-Type')[0]);
        $this->assertStringContainsString('charset=UTF-8', $this->device->requests[2]->header('Content-Type')[0]);
    }

    public function testApiKeyIsEncryptedHiddenAndNeverInLogsDumpsOrMessages(): void
    {
        $setting = $this->settingModel();

        $raw = (string) DB::table('fiscal_settings')->where('id', $setting->id)->value('api_key_enc');
        $this->assertNotSame('', $raw);
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, $raw);
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, (string) json_encode($setting));
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, (string) json_encode($setting->toArray()));
        $this->assertTrue($setting->hasApiKey());

        $profile = new FiscalProfile('ba-srp', FiscalTransport::Local, 'http://x.test', FakeOfsDevice::KEY);
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, print_r($profile, true));
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, serialize($profile));
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, var_export($profile->__debugInfo(), true));

        // Poslije rada: ni izlaz komande, ni audit, ni outbox, ni device_state ne sadrze kljuc.
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $this->device->postQueue = [['status' => 400]];
        $this->processAll();
        $dump = (string) json_encode([
            DB::table('fiscal_outbox')->get(), DB::table('fiscal_receipts')->get(),
            DB::table('fiscal_settings')->get()->map(fn ($r) => (array) $r)->all(),
            DB::table('audit_logs')->where('event_type', 'like', 'fiscal.%')->get(),
        ]);
        $this->assertStringNotContainsString(FakeOfsDevice::KEY, $dump);
        $this->assertStringNotContainsString('ofs.test', (string) json_encode(DB::table('fiscal_outbox')->get()), 'URL nije u outbox-u');
        $this->assertSame(FiscalOutbox::FAILED, $this->outbox($invoice)->status);
    }

    public function testUnsafeUrlsAreRejected(): void
    {
        foreach (['ftp://x', 'http://user:pw@x.test', 'http://169.254.169.254/latest', 'nonsense', 'http://x.test/?k=1'] as $url) {
            try {
                FiscalUrl::normalize($url);
                $this->fail("URL treba odbiti: {$url}");
            } catch (FiscalConfigurationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('http://192.168.1.50:3566', FiscalUrl::normalize('http://192.168.1.50:3566/'));
    }

    public function testStatusIsCachedBrieflyBetweenPreflightAndSend(): void
    {
        $this->paidInvoice(FiscalOperatingMode::Required);
        $this->processAll();

        $this->assertCount(1, array_filter($this->device->paths, fn (string $p): bool => $p === 'GET /api/status'));
    }

    // ------------------------------------------------------------------ helpers

    // ------------------------------------------------------ mojpsihoterapeut: specificnosti

    public function testRequestCarriesOnlyANeutralNameAndTheInvoiceTotalNeverOwnerAnimalOrClinicData(): void
    {
        $invoice = $this->paidInvoice(FiscalOperatingMode::Required);
        $invoice->forceFill(['notes' => ['Privatna napomena o zahvatu'], 'line_items' => [['service_name' => 'Operacija psa Reks - dijagnoza x', 'total' => 180]]])->save();
        $this->processAll();

        $json = (string) json_encode([$this->device->posts, DB::table('fiscal_outbox')->get(), DB::table('fiscal_receipts')->get()]);

        foreach ([self::CLIENT_NAME, self::ORG_NAME, 'Privatna napomena', (string) $invoice->invoice_number, 'Operacija psa', 'dijagnoza x', (string) $this->organization->slug] as $secret) {
            $this->assertStringNotContainsString($secret, $json, 'U zahtjevu/outbox-u/racunu ne smije biti: '.$secret);
        }

        $body = $this->device->posts[0]['body']['invoiceRequest'];
        $this->assertSame('Usluga', $body['items'][0]['name']);
        $this->assertEquals(180.0, $body['items'][0]['totalAmount']);
        $this->assertCount(1, $body['items']);
        $this->assertArrayNotHasKey('referentDocumentNumber', $body, 'Prodaja nema referentni dokument.');
    }

    public function testDepositAndPackageInvoicesAreNotRoutedThroughTheOutbox(): void
    {
        $this->settingModel()->forceFill(['mode' => FiscalOperatingMode::Required])->save();
        $routing = app(FiscalRouting::class);

        $plain = $this->makeIssuedInvoice();
        $this->assertNotNull($routing->settingFor($plain), 'Obican racun ide kroz outbox.');

        // Placanje depozita (DEP-*) i paketa (PKG-*) je avans [PROVJERA].
        foreach (['DEP-1', 'PKG-1'] as $number) {
            $invoice = $this->makeIssuedInvoice();
            Payment::create([
                'organization_id' => $this->organization->id, 'invoice_id' => $invoice->id, 'owner_id' => $invoice->owner_id,
                'payment_number' => $number.'-'.Str::random(4), 'amount' => '50.00', 'currency' => 'BAM', 'method' => 'cash', 'status' => 'completed', 'paid_at' => now(),
            ]);
            $this->assertTrue(FiscalAdvanceGuard::carriesAdvance($invoice), $number);
            $this->assertNull($routing->settingFor($invoice), $number.' je avans: ostaje na postojecem toku');
        }

        // Prodaja paketa: racun je vezan za owner_packages.invoice_id.
        $package = $this->makeIssuedInvoice();
        DB::table('owner_packages')->insert([
            'organization_id' => $this->organization->id, 'owner_id' => $package->owner_id, 'name' => 'Paket', 'service_ids' => '[]', 'sessions_total' => 3,
            'purchased_at' => now(), 'invoice_id' => $package->id, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->assertNull($routing->settingFor($package), 'Prodaja paketa je avans: van OFS toka.');
    }

    public function testManualStatusChangeToPaidIsHeldInRequiredModeAndEveryFlowGoesThroughTheOutbox(): void
    {
        $this->settingModel()->forceFill(['mode' => FiscalOperatingMode::Required])->save();
        $invoice = $this->makeIssuedInvoice();

        // Rucna izmjena (npr. forma u panelu) ne zaobilazi fiskalizaciju.
        $invoice->update(['status' => 'paid', 'paid_at' => now()]);

        $this->assertSame('issued', $this->fresh($invoice)->status);
        $this->assertSame(1, FiscalOutbox::withoutTenantScope()->where('invoice_id', $invoice->id)->count());

        $this->processAll();
        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->assertNotNull($this->fresh($invoice)->fiscal_number);
    }

    public function testPracticeWithoutActiveSettingsKeepsTheExistingFlowUntouched(): void
    {
        $this->settingModel()->forceFill(['mode' => FiscalOperatingMode::Off])->save();
        $invoice = $this->makeIssuedInvoice();
        $invoice->recordPayment(180.0, $this->user);

        $this->assertSame('paid', $this->fresh($invoice)->status);
        $this->assertNull($this->fresh($invoice)->fiscal_number);
        $this->assertSame(0, FiscalOutbox::withoutTenantScope()->where('invoice_id', $invoice->id)->count());
        $this->assertSame([], $this->device->paths);
    }

    public function testOtherJurisdictionsNeverRouteToOfsAndTheManualChoiceBeatsTheCity(): void
    {
        $this->settingModel()->forceFill(['mode' => FiscalOperatingMode::Required])->save();
        $routing = app(FiscalRouting::class);

        // `fbi` (Federacija BiH), NULL bez grada (BiH bez entiteta: ne pretpostavlja se) i `serbia` (Srbija nije Republika Srpska) ne idu u OFS.
        foreach (['fbi', null, 'serbia'] as $choice) {
            $this->organization->forceFill(['fiscalization_jurisdiction' => $choice, 'city_id' => null])->save();
            $this->assertNull($routing->settingFor($this->makeIssuedInvoice()), 'Ne ide u OFS: '.var_export($choice, true));
        }

        // Rucni izbor `rs` ima prednost; bez izbora entitet se izvodi iz grada (geo_cities.area_code), ali ne iz drzave sama.
        $this->organization->forceFill(['fiscalization_jurisdiction' => 'rs'])->save();
        $this->assertNotNull($routing->settingFor($this->makeIssuedInvoice()));

        $cityId = DB::table('geo_cities')->insertGetId(['geonames_id' => random_int(100000000, 999999999), 'country_code' => 'BA', 'area_code' => 'srp', 'name' => 'Testgrad', 'kind' => 'city', 'search' => 'testgrad', 'is_active' => true]);
        $this->organization->forceFill(['fiscalization_jurisdiction' => null, 'city_id' => $cityId])->save();
        $this->assertNotNull($routing->settingFor($this->makeIssuedInvoice()), 'Grad u Republici Srpskoj odreduje entitet kad nema rucnog izbora.');
        DB::table('geo_cities')->where('id', $cityId)->update(['area_code' => 'fbih']);
        $this->assertNull($routing->settingFor($this->makeIssuedInvoice()), 'Grad u Federaciji ne ide u OFS.');
    }

    private function settingModel(): FiscalSetting
    {
        $setting = FiscalSetting::withoutTenantScope()->where('organization_id', $this->organization->id)->first();

        if ($setting instanceof FiscalSetting) {
            return $setting;
        }

        return FiscalSetting::create([
            'organization_id' => $this->organization->id,
            'jurisdiction' => 'ba-srp',
            'mode' => FiscalOperatingMode::Required,
            'transport' => FiscalTransport::Local,
            'base_url' => 'http://ofs.test:3566',
            'api_key_enc' => FakeOfsDevice::KEY,
            'device_serial' => '01-0001-TESTSERIAL',
            'default_tax_label' => 'F',
        ]);
    }

    private function makeIssuedInvoice(?string $total = '180.00', ?Owner $owner = null): Invoice
    {
        $owner ??= $this->makeOwner($this->organization, Str::lower(Str::random(8)).'@example.test', self::CLIENT_NAME);
        $number = (string) random_int(1000, 999999);

        return Invoice::create([
            'organization_id' => $this->organization->id,
            'owner_id' => $owner->id,
            'invoice_number' => 'INV-'.$number,
            'type' => 'standard',
            'status' => 'issued',
            'issue_date' => '2026-12-10',
            'due_date' => '2026-12-24',
            'subtotal' => $total,
            'vat_amount' => 0,
            'total' => $total,
            'paid_amount' => 0,
            'currency' => 'BAM',
            'line_items' => [],
        ]);
    }

    /** Naplata: evidentirana uplata + Invoice::recordPayment (InvoiceFiscalObserver odlucuje o outbox toku). */
    private function paidInvoice(FiscalOperatingMode $mode, string $method = 'cash'): Invoice
    {
        $this->settingModel()->forceFill(['mode' => $mode])->save();
        $invoice = $this->makeIssuedInvoice();
        $this->pay($invoice, $method);

        return $invoice;
    }

    private function pay(Invoice $invoice, string $method = 'cash', ?string $number = null): void
    {
        Payment::create([
            'organization_id' => $this->organization->id, 'invoice_id' => $invoice->id, 'owner_id' => $invoice->owner_id,
            'payment_number' => $number ?? 'PAY-'.Str::random(8), 'amount' => $invoice->total, 'currency' => 'BAM', 'method' => $method,
            'status' => 'completed', 'paid_at' => now(),
        ]);
        $invoice->refresh()->recordPayment((float) $invoice->total, $this->user);
    }

    private function processAll(): void
    {
        app(FiscalOutboxProcessor::class)->processDue($this->organization->id);
    }

    private function fresh(Invoice $invoice): Invoice
    {
        return Invoice::query()->where('organization_id', $invoice->organization_id)->whereKey($invoice->id)->firstOrFail();
    }

    private function outbox(Invoice $invoice, string $kind = 'sale'): FiscalOutbox
    {
        if ($kind === 'sale' && $this->settingModel()->training_mode) {
            $kind = 'training';
        }

        return FiscalOutbox::withoutTenantScope()->where('invoice_id', $invoice->id)->where('kind', $kind)->orderBy('created_at')->firstOrFail();
    }

    /** @return list<FiscalReceipt> */
    private function receipts(Invoice $invoice, ?string $kind = null): array
    {
        $query = FiscalReceipt::withoutTenantScope()->where('invoice_id', $invoice->id);

        if ($kind !== null) {
            $query->where('kind', $kind);
        }

        return $query->orderBy('created_at')->get()->all();
    }

    /** @return array<string, mixed> */
    private function bodyFor(string $requestId): array
    {
        foreach ($this->device->posts as $post) {
            if ($post['request_id'] === $requestId) {
                /** @var array<string, mixed> $body */
                $body = $post['body']['invoiceRequest'];

                return $body;
            }
        }

        $this->fail('Nema POST-a za RequestId '.$requestId);
    }
}
