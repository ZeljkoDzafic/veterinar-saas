<?php

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Models\FiscalSetting;
use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Fiscal\Dto\FiscalItem;
use App\Support\Fiscal\Dto\FiscalPayment;
use App\Support\Fiscal\Dto\FiscalReference;
use App\Support\Fiscal\Dto\FiscalRequest;
use App\Support\Fiscal\FiscalKind;
use App\Support\Fiscal\FiscalPaymentType;

/**
 * Pravi neutralni FiscalRequest iz fakture. Na racun ide SAMO neutralan naziv ("Usluga" ili prepisani fiscal_name), kod, kolicina 1, UKUPAN iznos racuna,
 * oznaka i nacini placanja. Nista o vlasniku, zivotinji, dijagnozi, lijeku ni opisu zahvata (stari `buyer_*` podaci se ne salju). Racun je jedna stavka:
 * stavke fakture (`line_items`) nose nazive usluga i ne citaju se.
 */
class InvoiceFiscalRequestBuilder
{
    public function __construct(private readonly FiscalItemCodes $codes) {}

    public function build(
        Invoice $invoice,
        FiscalSetting $setting,
        string $requestId,
        FiscalKind $kind,
        ?FiscalReference $reference = null,
    ): FiscalRequest {
        $total = number_format((float) $invoice->total, 2, '.', '');
        $code = $this->codes->forPriceItem((string) $invoice->organization_id, null);

        $item = new FiscalItem(
            name: $this->codes->nameFor((string) $invoice->organization_id, null, $code),
            code: $code->code(),
            quantity: '1.000',
            unitPrice: $total,
            totalAmount: $total,
            taxLabel: $code->tax_label,
        );

        return new FiscalRequest(
            requestId: $requestId,
            kind: $kind,
            items: [$item],
            payments: $this->payments($invoice, $total),
            reference: $reference,
            cashier: $setting->cashier,
        );
    }

    /**
     * Zavrsene uplate grupisane po nacinu placanja; racun bez evidentirane uplate ide kao jedna uplata `Other` na ukupan iznos [PROVJERA]: nacin placanja se ne pogadja.
     *
     * @return list<FiscalPayment>
     */
    private function payments(Invoice $invoice, string $total): array
    {
        $byType = [];

        $payments = Payment::withoutGlobalScopes()
            ->where('organization_id', $invoice->organization_id)
            ->where('invoice_id', $invoice->id)
            ->where('status', 'completed')
            ->get();

        foreach ($payments as $payment) {
            $type = FiscalPaymentMapper::map($payment->method);
            $byType[$type->value] = bcadd($byType[$type->value] ?? '0.00', number_format((float) $payment->amount, 2, '.', ''), 2);
        }

        if ($byType === []) {
            return [new FiscalPayment(FiscalPaymentType::Other, $total)];
        }

        $result = [];
        foreach ($byType as $type => $amount) {
            $result[] = new FiscalPayment(FiscalPaymentType::from($type), $amount);
        }

        return $result;
    }
}
