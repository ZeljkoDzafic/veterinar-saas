<?php

namespace App\Console\Commands;

use App\Domain\Billing\SubscriptionPayments\SubscriptionPayments;
use App\Models\SubscriptionPayment;
use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Podsjetnik praksama za otvorene RUCNE naloge kojima rok placanja istice u narednih `reminder_days_before` dana ili je istekao. Najvise jedan
 * podsjetnik dnevno po nalogu. Poruka nosi samo iznos, poziv na broj i rok (bez podataka klijenata). Radi kroz SubscriptionPayments::remindDue (SystemContext).
 */
class RemindSubscriptionPayments extends Command
{
    protected $signature = 'subscription-payments:remind';

    protected $description = 'Salje podsjetnik za rucne naloge za placanje pretplate kojima rok istice ili je istekao.';

    public function handle(SubscriptionPayments $payments): int
    {
        $sent = $payments->remindDue(function (SubscriptionPayment $payment): void {
            $emails = DB::table('users')
                ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->where('user_roles.organization_id', $payment->organization_id)->where('roles.key', 'org_admin')->whereNotNull('users.email')
                ->pluck('users.email')->unique()->all();
            $text = __('subscription_payments.reminder_body', [
                'amount' => number_format($payment->amount_minor / 100, 2, ',', '.').' '.trim($payment->currency),
                'reference' => $payment->reference_number,
                'due' => $payment->due_on?->format('d.m.Y.') ?? '',
            ]);

            foreach ($emails as $email) {
                if (is_string($email)) {
                    Mail::raw($text, static fn (Message $message) => $message->to($email)->subject(__('subscription_payments.reminder_subject')));
                }
            }
        });

        $this->info(sprintf('Poslato podsjetnika: %d.', $sent));

        return self::SUCCESS;
    }
}
