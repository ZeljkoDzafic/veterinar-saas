<?php

namespace App\Domain\Billing\Fiscalization\Ofs;

use App\Models\Invoice;
use App\Support\Fiscal\FiscalOperatingMode;
use Illuminate\Support\Facades\DB;

/**
 * Jedino mjesto gdje se naplata fakture spaja sa fiskalnim outbox-om, za SVE tokove koji racun prevode u `paid` (Invoice::recordPayment, Payment::complete, depozit,
 * paket, rucna izmjena statusa u panelu). Nijedan od njih ne zna za fiskalizaciju.
 *
 * Organizacija BEZ aktivnih fiskalnih postavki (mod off, platformski prekidac iskljucen ili nepodrzana jurisdikcija) i racuni sa avansom (FiscalAdvanceGuard)
 * ostaju na postojecem toku, nepromijenjeni. Inace, pri prelazu u `paid`:
 *  - mod `required`: status ostaje kakav je bio ("ceka fiskalizaciju"); obrada outbox-a ga prebacuje u `paid` tek kad uredjaj vrati fiskalni racun
 *    (u istom upisu postavlja `fiscal_number`, pa ovaj observer to prepusta);
 *  - mod `optional` / probni rad: racun postaje `paid` odmah, naplata se ne drzi, a fiskalni zahtjev ide u outbox.
 * Red outbox-a se upisuje u istoj transakciji kao izmjena fakture, a HTTP poziv ide tek poslije commit-a (posao).
 */
class InvoiceFiscalObserver
{
    /**
     * Statican: Eloquent pravi novu instancu observera za svaki dogadjaj, pa stanje izmedju `updating` i `saved` ne smije biti u instanci.
     *
     * @var array<string, bool>
     */
    private static array $queued = [];

    public function __construct(private readonly FiscalRouting $routing, private readonly FiscalOutboxService $outbox) {}

    public function updating(Invoice $invoice): void
    {
        if (! $invoice->isDirty('status') || $invoice->status !== 'paid' || ($invoice->isDirty('fiscal_number') && $invoice->fiscal_number !== null)) {
            return;
        }

        $setting = $this->routing->settingFor($invoice);

        if ($setting === null) {
            return;
        }

        self::$queued[(string) $invoice->id] = true;

        if (FiscalRouting::effectiveMode($setting) === FiscalOperatingMode::Required) {
            // Zadrzi prethodno stanje: racun je placen tek kad je fiskalizovan (primljeni iznos ostaje evidentiran u paid_amount).
            $invoice->status = (string) $invoice->getOriginal('status');
            $invoice->paid_at = $invoice->getOriginal('paid_at');
        }
    }

    public function saved(Invoice $invoice): void
    {
        $id = (string) $invoice->id;

        if (! (self::$queued[$id] ?? false)) {
            return;
        }

        unset(self::$queued[$id]);

        $setting = $this->routing->settingFor($invoice);

        if ($setting === null) {
            return;
        }

        $entry = DB::transaction(fn () => $this->outbox->enqueueSale($invoice, $setting));
        $this->outbox->dispatch($entry);
    }
}
