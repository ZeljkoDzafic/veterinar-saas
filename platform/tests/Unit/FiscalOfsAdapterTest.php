<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Fiscal\Dto\DeviceStatus;
use App\Support\Fiscal\Dto\FiscalItem;
use App\Support\Fiscal\Dto\FiscalPayment;
use App\Support\Fiscal\Dto\FiscalProfile;
use App\Support\Fiscal\Dto\FiscalReference;
use App\Support\Fiscal\Dto\FiscalRequest;
use App\Support\Fiscal\Exceptions\FiscalConfigurationException;
use App\Support\Fiscal\Exceptions\FiscalNotAvailableException;
use App\Support\Fiscal\Fbih\FbihFiscalAdapter;
use App\Support\Fiscal\FiscalAdapters;
use App\Support\Fiscal\FiscalKind;
use App\Support\Fiscal\FiscalOutcomeStatus;
use App\Support\Fiscal\FiscalPaymentType;
use App\Support\Fiscal\FiscalTransport;
use App\Support\Fiscal\Ofs\OfsRsFiscalAdapter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class FiscalOfsAdapterTest extends TestCase
{
    private function profile(): FiscalProfile
    {
        return new FiscalProfile('ba-srp', FiscalTransport::Local, 'http://dev.test:3566', 'k');
    }

    private function request(FiscalKind $kind = FiscalKind::Sale, ?FiscalReference $ref = null): FiscalRequest
    {
        return new FiscalRequest(
            'abcdef0123456789abcdef0123456789',
            $kind,
            [new FiscalItem('Pregled', '00000042', '1.000', '50.00', '50.00', 'F')],
            [new FiscalPayment(FiscalPaymentType::Card, '50.00')],
            $ref,
        );
    }

    public function testStatusPicksTheLatestValidGroupFromAllTaxRatesWhenThereIsNoCurrentGroup(): void
    {
        Cache::flush();
        Http::preventStrayRequests();
        Http::fake([
            '*/api/attention' => Http::response('', 200),
            '*/api/status' => Http::response([
                'sdcDateTime' => '2026-12-14T10:00:00.000+01:00',
                'gsc' => [],
                'allTaxRates' => [
                    ['groupId' => 1, 'validFrom' => '2020-01-01T00:00:00.000+01:00', 'taxCategories' => [['taxRates' => [['label' => 'A', 'rate' => 17]]]]],
                    ['groupId' => 2, 'validFrom' => '2024-01-01T00:00:00.000+01:00', 'taxCategories' => [['taxRates' => [['label' => 'Ђ', 'rate' => 17], ['label' => 'Г', 'rate' => 0]]]]],
                    ['groupId' => 3, 'validFrom' => '2030-01-01T00:00:00.000+01:00', 'taxCategories' => [['taxRates' => [['label' => 'Z', 'rate' => 99]]]]],
                ],
            ]),
        ]);

        $status = (new OfsRsFiscalAdapter)->attention($this->profile());

        $this->assertTrue($status->isReady());
        $this->assertSame(2, $status->taxGroupId);
        $this->assertSame(['Ђ', 'Г'], array_keys($status->taxLabels));
        $this->assertFalse($status->hasLabel('A'));
        $this->assertFalse($status->hasLabel('Z'), 'buduca grupa se ne koristi');
    }

    public function testUnauthorizedKeyAndUnreachableDeviceAreDistinguished(): void
    {
        Http::fake(['*' => Http::response('', 401)]);
        $this->assertSame(DeviceStatus::PROBLEM_UNAUTHORIZED, (new OfsRsFiscalAdapter)->attention($this->profile())->problem);

        Http::swap(new Factory);
        Http::fake(['*' => Http::response('', 503)]);
        $this->assertSame(DeviceStatus::PROBLEM_UNAVAILABLE, (new OfsRsFiscalAdapter)->attention($this->profile())->problem);
    }

    public function testAdapterValidatesCodesAmountsAndRequestIdBeforeSending(): void
    {
        Http::preventStrayRequests();
        $adapter = new OfsRsFiscalAdapter;

        $badCode = new FiscalRequest('abcdef0123456789abcdef0123456789', FiscalKind::Sale, [new FiscalItem('X', '1234', '1.000', '5.00', '5.00', 'F')], [new FiscalPayment(FiscalPaymentType::Cash, '5.00')]);
        $this->assertSame('invalid_item_code', $adapter->issue($badCode, $this->profile())->errorClass);

        $mismatch = new FiscalRequest('abcdef0123456789abcdef0123456789', FiscalKind::Sale, [new FiscalItem('X', '00001234', '1.000', '5.00', '5.00', 'F')], [new FiscalPayment(FiscalPaymentType::Cash, '6.00')]);
        $this->assertSame('amount_mismatch', $adapter->issue($mismatch, $this->profile())->errorClass);

        $badId = new FiscalRequest('not-alphanumeric-id', FiscalKind::Sale, [new FiscalItem('X', '00001234', '1.000', '5.00', '5.00', 'F')], [new FiscalPayment(FiscalPaymentType::Cash, '5.00')]);
        $this->assertSame('invalid_request_id', $adapter->issue($badId, $this->profile())->errorClass);

        Http::assertNothingSent();
    }

    public function testRefundAndCopyNeedAReferenceAndWrongKindIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->request(FiscalKind::Refund);
    }

    public function testIssueRejectsRefundKind(): void
    {
        $ref = new FiscalReference('DEV-DEV-1', CarbonImmutable::parse('2026-12-14T10:00:00+01:00'));
        $this->expectException(\InvalidArgumentException::class);
        (new OfsRsFiscalAdapter)->issue($this->request(FiscalKind::Refund, $ref), $this->profile());
    }

    public function testReconcileDistinguishesFoundEmptyAndInconclusive(): void
    {
        $adapter = new OfsRsFiscalAdapter;

        Http::fake(['*' => Http::response('', 200)]);
        $this->assertNull($adapter->reconcile('abc', $this->profile()));

        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['invoiceNumber' => 'A-B-1', 'sdcDateTime' => '2026-12-14T10:00:00+01:00'], 200)]);
        $found = $adapter->reconcile('abc', $this->profile());
        $this->assertSame(FiscalOutcomeStatus::Fiscalized, $found?->status);
        $this->assertSame('A-B-1', $found->fiscalNumber);

        Http::swap(new Factory);
        Http::fake(['*' => Http::response('boom', 500)]);
        $this->assertSame(FiscalOutcomeStatus::Retry, $adapter->reconcile('abc', $this->profile())?->status);
    }

    public function testFbihSkeletonIsFailClosedAndRegistryRefusesUnknownJurisdictions(): void
    {
        Http::preventStrayRequests();
        $adapter = new FbihFiscalAdapter;

        foreach ([
            fn () => $adapter->issue($this->request(), $this->profile()),
            fn () => $adapter->reconcile('x', $this->profile()),
        ] as $call) {
            try {
                $call();
                $this->fail('FBiH mora baciti "not available".');
            } catch (FiscalNotAvailableException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(DeviceStatus::PROBLEM_NOT_AVAILABLE, $adapter->attention($this->profile())->problem);
        $this->assertInstanceOf(FbihFiscalAdapter::class, app(FiscalAdapters::class)->for('ba-fbih'));
        $this->assertInstanceOf(OfsRsFiscalAdapter::class, app(FiscalAdapters::class)->for('ba-srp'));

        $this->expectException(FiscalNotAvailableException::class);
        app(FiscalAdapters::class)->for('rs');
    }

    public function testCloudProfileRequiresASerialNumber(): void
    {
        $this->expectException(FiscalConfigurationException::class);
        new FiscalProfile('ba-srp', FiscalTransport::Cloud, 'https://cloud.test', 'k', null);
    }
}
