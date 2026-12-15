<?php

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

/**
 * Racuni koji nose AVANS se NE salju kroz OFS outbox: depozit pri rezervaciji (racun na koji je depozit primijenjen, `appointment_deposits.applied_invoice_id`,
 * placanje `DEP-*`) i prodaja paketa termina (`owner_packages.invoice_id`, placanje `PKG-*`).
 *
 * Paket `App\Support\Fiscal` ne implementira avansni racun (OFS `Advance`, `/api/invoices/final`), a po Zakonu o fiskalizaciji RS (cl. 4 i 6) avans moze biti
 * fiskalni promet u trenutku uplate [PROVJERA kod PURS-a i poreskog savjetnika]. Konacni racun na PUN iznos bez avansnog racuna bi bio pogresna prijava prometa,
 * pa takav racun ostaje na postojecem (fail-closed) toku dok se avansi ne implementiraju.
 */
class FiscalAdvanceGuard
{
    public static function carriesAdvance(Invoice $invoice): bool
    {
        if (DB::table('appointment_deposits')->where('organization_id', $invoice->organization_id)->where('applied_invoice_id', $invoice->id)->exists()) {
            return true;
        }

        if (DB::table('owner_packages')->where('organization_id', $invoice->organization_id)->where('invoice_id', $invoice->id)->exists()) {
            return true;
        }

        return DB::table('payments')
            ->where('organization_id', $invoice->organization_id)
            ->where('invoice_id', $invoice->id)
            ->where(fn ($q) => $q->where('payment_number', 'like', 'DEP-%')->orWhere('payment_number', 'like', 'PKG-%'))
            ->exists();
    }
}
