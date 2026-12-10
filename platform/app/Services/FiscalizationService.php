<?php

namespace App\Services;

use App\Domain\Billing\Fiscalization\Adapters\FbiAdapter;
use App\Domain\Billing\Fiscalization\Adapters\FiscalizationAdapterInterface;
use App\Models\FiscalizationLog;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;

class FiscalizationService
{
    protected array $adapters = [];

    public function __construct()
    {
        // Adapters are instantiated lazily (after the enabled check) because they read certificates.
        $this->adapters = [
            'fbi' => FbiAdapter::class,
            // 'rs' => new RsAdapter(),
            // 'serbia' => new SerbiaAdapter(),
            // 'mk' => new MkAdapter(),
        ];
    }

    public function fiscalize(Invoice $invoice): array
    {
        $jurisdiction = $invoice->fiscalization_jurisdiction ?? config('fiscalization.default');
        $adapter = $this->getAdapter($jurisdiction);

        $payload = $this->buildPayload($invoice);

        $log = FiscalizationLog::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'jurisdiction' => $jurisdiction,
            'request_type' => 'fiscalize',
            'request_payload' => $payload,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        try {
            $result = $adapter->fiscalize($payload);

            $log->update([
                'response_payload' => $result,
                'status' => $result['success'] ? 'success' : 'failed',
                'fiscal_number' => $result['fiscal_number'] ?? null,
                'qr_code' => $result['qr_code'] ?? null,
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
                'responded_at' => now(),
            ]);

            if ($result['success']) {
                $invoice->update([
                    'fiscal_number' => $result['fiscal_number'],
                    'fiscalization_response' => $result,
                    'fiscalization_qr' => $result['qr_code'],
                ]);
            } else {
                $invoice->update([
                    'fiscalization_errors' => array_merge($invoice->fiscalization_errors ?? [], [$result]),
                ]);
            }

            return $result;
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_code' => 'EXCEPTION',
                'error_message' => $e->getMessage(),
                'responded_at' => now(),
            ]);

            $invoice->update([
                'fiscalization_errors' => array_merge($invoice->fiscalization_errors ?? [], [[
                    'error' => $e->getMessage(),
                    'at' => now()->toIso8601String(),
                ]]),
            ]);

            Log::error('Fiscalization failed', [
                'invoice_id' => $invoice->id,
                'jurisdiction' => $jurisdiction,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    public function refund(Invoice $invoice, float $amount, string $reason): array
    {
        $jurisdiction = $invoice->fiscalization_jurisdiction ?? config('fiscalization.default');
        $adapter = $this->getAdapter($jurisdiction);

        $payload = [
            'fiscal_number' => $invoice->fiscal_number,
            'amount' => $amount,
            'reason' => $reason,
        ];

        $log = FiscalizationLog::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'jurisdiction' => $jurisdiction,
            'request_type' => 'refund',
            'request_payload' => $payload,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        try {
            $result = $adapter->refund($payload);

            $log->update([
                'response_payload' => $result,
                'status' => $result['success'] ? 'success' : 'failed',
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
                'responded_at' => now(),
            ]);

            return $result;
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_code' => 'EXCEPTION',
                'error_message' => $e->getMessage(),
                'responded_at' => now(),
            ]);

            throw $e;
        }
    }

    public function void(Invoice $invoice, string $reason): array
    {
        $jurisdiction = $invoice->fiscalization_jurisdiction ?? config('fiscalization.default');
        $adapter = $this->getAdapter($jurisdiction);

        $payload = [
            'fiscal_number' => $invoice->fiscal_number,
            'reason' => $reason,
        ];

        $log = FiscalizationLog::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'jurisdiction' => $jurisdiction,
            'request_type' => 'void',
            'request_payload' => $payload,
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        try {
            $result = $adapter->void($payload);

            $log->update([
                'response_payload' => $result,
                'status' => $result['success'] ? 'success' : 'failed',
                'error_code' => $result['error_code'] ?? null,
                'error_message' => $result['error_message'] ?? null,
                'responded_at' => now(),
            ]);

            return $result;
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_code' => 'EXCEPTION',
                'error_message' => $e->getMessage(),
                'responded_at' => now(),
            ]);

            throw $e;
        }
    }

    public function checkStatus(Invoice $invoice): array
    {
        $jurisdiction = $invoice->fiscalization_jurisdiction ?? config('fiscalization.default');
        $adapter = $this->getAdapter($jurisdiction);

        $log = FiscalizationLog::create([
            'organization_id' => $invoice->organization_id,
            'invoice_id' => $invoice->id,
            'jurisdiction' => $jurisdiction,
            'request_type' => 'status_check',
            'status' => 'pending',
            'requested_at' => now(),
        ]);

        try {
            $result = $adapter->checkStatus($invoice->fiscal_number);

            $log->update([
                'response_payload' => $result,
                'status' => $result['success'] ? 'success' : 'failed',
                'responded_at' => now(),
            ]);

            return $result;
        } catch (\Exception $e) {
            $log->update([
                'status' => 'failed',
                'error_code' => 'EXCEPTION',
                'error_message' => $e->getMessage(),
                'responded_at' => now(),
            ]);

            throw $e;
        }
    }

    protected function getAdapter(string $jurisdiction): FiscalizationAdapterInterface
    {
        if (! config("fiscalization.jurisdictions.{$jurisdiction}.enabled", false)) {
            throw new \RuntimeException("Fiscalization is disabled for jurisdiction: {$jurisdiction}");
        }

        if (! isset($this->adapters[$jurisdiction])) {
            throw new \Exception("Fiscalization adapter not found for jurisdiction: {$jurisdiction}");
        }

        $adapter = $this->adapters[$jurisdiction];

        return is_string($adapter) ? new $adapter : $adapter;
    }

    protected function buildPayload(Invoice $invoice): array
    {
        $owner = $invoice->owner;
        $animal = $invoice->animal;

        return [
            'invoice_number' => $invoice->invoice_number,
            'issue_date' => $invoice->issue_date->format('Y-m-d\TH:i:s'),
            'buyer_name' => $owner->getFullName(),
            'buyer_tax_number' => $owner->tax_id ?? '',
            'buyer_address' => $owner->address,
            'buyer_city' => $owner->city,
            'buyer_country' => $owner->country_code,
            'line_items' => $this->neutralLineItems((array) $invoice->line_items),
            'total' => $invoice->total,
            'vat_amount' => $invoice->vat_amount,
            'currency' => $invoice->currency,
        ];
    }

    /**
     * Reduce line items to the allowlisted keys with a neutral service name.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    protected function neutralLineItems(array $items): array
    {
        $allowed = array_flip((array) config('fiscalization.payload_allowlist', []));
        $neutral = (string) config('fiscalization.neutral_line_item_name', 'Usluga');

        return array_values(array_map(function ($item) use ($allowed, $neutral): array {
            $row = array_intersect_key((array) $item, $allowed);
            $row['service_name'] = $neutral;

            return $row;
        }, $items));
    }
}
