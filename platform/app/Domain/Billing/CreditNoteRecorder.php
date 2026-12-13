<?php

declare(strict_types=1);

namespace App\Domain\Billing;

use App\Models\AppointmentDeposit;
use App\Models\Invoice;
use App\Models\OwnerPackage;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Str;

/**
 * E-02: kad je povrat depozita ili paketa evidentiran, vodi se NACRT kreditne note kao ZAPIS STANJA (da knjigovodstvo vidi
 * šta je vraćeno). Ovo nije isplata i nije fiskalni dokument: nacrt se ne izdaje, ne fiskalizuje i ne dobija fiskalni broj
 * sam od sebe; oznaka broja je privremena (`KN-...`), a format broja, PDV i fiskalni tretman povrata je odluka računovodstva
 * (NEPOTVRĐENO). Idempotentno: jedan nacrt po depozitu / paketu. Isključuje se sa `deposits.refund.credit_note_draft=false`.
 */
final class CreditNoteRecorder
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function forDeposit(AppointmentDeposit $deposit): ?Invoice
    {
        if ($deposit->refund_amount === null) {
            return null;
        }

        return $this->record('deposit_id', (int) $deposit->id, (int) $deposit->organization_id, (int) $deposit->owner_id, (string) $deposit->refund_amount, (string) $deposit->currency, 'deposit', 'deposit.credit_note_drafted', 'KN-DEP-'.$deposit->id, $deposit->appointment_id !== null ? (int) $deposit->appointment_id : null, [
            'applied_invoice_id' => $deposit->applied_invoice_id,
        ]);
    }

    public function forPackage(OwnerPackage $package): ?Invoice
    {
        if ($package->refund_amount === null) {
            return null;
        }

        return $this->record('owner_package_id', (int) $package->id, (int) $package->organization_id, (int) $package->owner_id, (string) $package->refund_amount, (string) $package->currency, 'package', 'package.credit_note_drafted', 'KN-PAK-'.$package->id, null, [
            'original_invoice_id' => $package->invoice_id,
        ]);
    }

    /** @param  array<string, mixed>  $extra */
    private function record(string $key, int $id, int $organizationId, int $ownerId, string $amount, string $currency, string $kind, string $event, string $number, ?int $appointmentId, array $extra): ?Invoice
    {
        if (! config('deposits.refund.credit_note_draft', true) || (float) $amount <= 0) {
            return null;
        }
        $existing = Invoice::query()->where('type', 'credit_note')->where('notes->'.$key, (string) $id)->first();
        if ($existing instanceof Invoice) {
            return $existing;
        }

        $invoice = Invoice::create([
            'organization_id' => $organizationId,
            'owner_id' => $ownerId,
            'appointment_id' => $appointmentId,
            'invoice_number' => $number,
            'type' => 'credit_note',
            'status' => 'draft',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->toDateString(),
            'subtotal' => $amount, 'vat_amount' => 0, 'total' => $amount, 'paid_amount' => 0,
            'currency' => $currency,
            'line_items' => [[
                'id' => (string) Str::uuid(), 'type' => 'refund_'.$kind, 'description' => 'refund_'.$kind, 'quantity' => 1,
                'unit_price' => (float) $amount, 'vat_rate' => 0.0, 'net' => (float) $amount, 'vat' => 0.0,
            ]],
            'notes' => [$key => $id, 'state_record_only' => true, 'kind' => $kind] + $extra,
        ]);
        $this->audit->record($event, $invoice, [$key => $id, 'amount' => $amount, 'currency' => $currency]);

        return $invoice;
    }
}
