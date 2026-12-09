<?php

namespace App\Domain\Billing\Fiscalization\Adapters;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FbiAdapter implements FiscalizationAdapterInterface
{
    protected string $endpoint;

    protected string $certPath;

    protected string $keyPath;

    protected string $caCertPath;

    protected bool $testMode;

    public function __construct()
    {
        $this->endpoint = config('fiscalization.jurisdictions.fbi.endpoint');
        $this->certPath = config('fiscalization.jurisdictions.fbi.cert');
        $this->keyPath = config('fiscalization.jurisdictions.fbi.key');
        $this->caCertPath = config('fiscalization.jurisdictions.fbi.ca_cert');
        $this->testMode = config('fiscalization.jurisdictions.fbi.test_mode', true);
    }

    public function fiscalize(array $payload): array
    {
        $xml = $this->buildFiscalizationXml($payload);
        $signedXml = $this->signXml($xml);

        try {
            $response = Http::withOptions([
                'verify' => $this->caCertPath,
                'cert' => [$this->certPath, $this->keyPath],
            ])->timeout(30)->post($this->endpoint.'/fiscalize', [
                'body' => $signedXml,
                'headers' => [
                    'Content-Type' => 'application/xml',
                    'SOAPAction' => 'Fiscalize',
                ],
            ]);

            return $this->parseResponse($response->body());
        } catch (\Exception $e) {
            Log::error('FBI fiscalization failed', ['error' => $e->getMessage(), 'payload' => $payload]);
            throw $e;
        }
    }

    public function refund(array $payload): array
    {
        $xml = $this->buildRefundXml($payload);
        $signedXml = $this->signXml($xml);

        try {
            $response = Http::withOptions([
                'verify' => $this->caCertPath,
                'cert' => [$this->certPath, $this->keyPath],
            ])->timeout(30)->post($this->endpoint.'/refund', [
                'body' => $signedXml,
                'headers' => [
                    'Content-Type' => 'application/xml',
                    'SOAPAction' => 'Refund',
                ],
            ]);

            return $this->parseResponse($response->body());
        } catch (\Exception $e) {
            Log::error('FBI refund failed', ['error' => $e->getMessage(), 'payload' => $payload]);
            throw $e;
        }
    }

    public function void(array $payload): array
    {
        $xml = $this->buildVoidXml($payload);
        $signedXml = $this->signXml($xml);

        try {
            $response = Http::withOptions([
                'verify' => $this->caCertPath,
                'cert' => [$this->certPath, $this->keyPath],
            ])->timeout(30)->post($this->endpoint.'/void', [
                'body' => $signedXml,
                'headers' => [
                    'Content-Type' => 'application/xml',
                    'SOAPAction' => 'Void',
                ],
            ]);

            return $this->parseResponse($response->body());
        } catch (\Exception $e) {
            Log::error('FBI void failed', ['error' => $e->getMessage(), 'payload' => $payload]);
            throw $e;
        }
    }

    public function checkStatus(string $fiscalNumber): array
    {
        $xml = $this->buildStatusCheckXml($fiscalNumber);
        $signedXml = $this->signXml($xml);

        try {
            $response = Http::withOptions([
                'verify' => $this->caCertPath,
                'cert' => [$this->certPath, $this->keyPath],
            ])->timeout(15)->post($this->endpoint.'/status', [
                'body' => $signedXml,
                'headers' => [
                    'Content-Type' => 'application/xml',
                    'SOAPAction' => 'CheckStatus',
                ],
            ]);

            return $this->parseResponse($response->body());
        } catch (\Exception $e) {
            Log::error('FBI status check failed', ['error' => $e->getMessage(), 'fiscal_number' => $fiscalNumber]);
            throw $e;
        }
    }

    protected function buildFiscalizationXml(array $payload): string
    {
        // FBI FISKALIZACIJA XML schema - simplified
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<tns:FiscalizeRequest xmlns:tns="http://fiskalizacija.fbi.gov.ba">
    <tns:Invoice>
        <tns:InvoiceNumber>{$payload['invoice_number']}</tns:InvoiceNumber>
        <tns:DateTime>{$payload['issue_date']}</tns:DateTime>
        <tns:Buyer>
            <tns:Name>{$payload['buyer_name']}</tns:Name>
            <tns:TaxNumber>{$payload['buyer_tax_number']}</tns:TaxNumber>
        </tns:Buyer>
        <tns:Items>
            {$this->buildItemsXml($payload['line_items'])}
        </tns:Items>
        <tns:TotalAmount>{$payload['total']}</tns:TotalAmount>
        <tns:VatAmount>{$payload['vat_amount']}</tns:VatAmount>
    </tns:Invoice>
</tns:FiscalizeRequest>
XML;
    }

    protected function buildItemsXml(array $items): string
    {
        $xml = '';
        foreach ($items as $item) {
            $xml .= <<<XML
            <tns:Item>
                <tns:Description>{$item['description']}</tns:Description>
                <tns:Quantity>{$item['quantity']}</tns:Quantity>
                <tns:UnitPrice>{$item['unit_price']}</tns:UnitPrice>
                <tns:VatRate>{$item['vat_rate']}</tns:VatRate>
            </tns:Item>
XML;
        }

        return $xml;
    }

    protected function buildRefundXml(array $payload): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<tns:RefundRequest xmlns:tns="http://fiskalizacija.fbi.gov.ba">
    <tns:OriginalFiscalNumber>{$payload['fiscal_number']}</tns:OriginalFiscalNumber>
    <tns:RefundAmount>{$payload['amount']}</tns:RefundAmount>
    <tns:Reason>{$payload['reason']}</tns:Reason>
</tns:RefundRequest>
XML;
    }

    protected function buildVoidXml(array $payload): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<tns:VoidRequest xmlns:tns="http://fiskalizacija.fbi.gov.ba">
    <tns:FiscalNumber>{$payload['fiscal_number']}</tns:FiscalNumber>
    <tns:Reason>{$payload['reason']}</tns:Reason>
</tns:VoidRequest>
XML;
    }

    protected function buildStatusCheckXml(string $fiscalNumber): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<tns:StatusCheckRequest xmlns:tns="http://fiskalizacija.fbi.gov.ba">
    <tns:FiscalNumber>{$fiscalNumber}</tns:FiscalNumber>
</tns:StatusCheckRequest>
XML;
    }

    protected function signXml(string $xml): string
    {
        // In production, use XMLSecLib or similar for proper XML signing
        // This is a placeholder - real implementation would sign with private key
        return $xml;
    }

    protected function parseResponse(string $xml): array
    {
        $doc = new \DOMDocument;
        $doc->loadXML($xml);

        $xpath = new \DOMXPath($doc);
        $xpath->registerNamespace('tns', 'http://fiskalizacija.fbi.gov.ba');

        return [
            'success' => (bool) $xpath->evaluate('boolean(//tns:Success)'),
            'fiscal_number' => $xpath->evaluate('string(//tns:FiscalNumber)'),
            'qr_code' => $xpath->evaluate('string(//tns:QRCode)'),
            'error_code' => $xpath->evaluate('string(//tns:ErrorCode)'),
            'error_message' => $xpath->evaluate('string(//tns:ErrorMessage)'),
            'raw_xml' => $xml,
        ];
    }
}
