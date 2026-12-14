# Plaćanja: naplata pretplate platforme i zamjenjivi payment gateway (Moj Veterinar)

Status: radna dokumentacija (2026-12-14). Sve ovdje je preporuka za ljudski pregled, ne pravno ni računovodstveno rješenje.
Oznaka **[PROVJERA]** = nije potvrđeno naspram dokumentacije/sandboxa provajdera. Isti obrazac kao u `servisnaknjiga` i `autoskola-saas` (`feat/payment-gateways`).

## 1. Mapa postojećeg sloja (stanje prije ove grane)

| Sloj | Ko plaća kome | Gdje je u kodu | Stanje |
|---|---|---|---|
| **A. Pretplata platforme** | ambulanta → platforma | `organizations.plan_code`, `plan_assigned_at`, `subscription_ends_at`, `trial_ends_at`; `EntitlementService`, `config/plans.php` (mehanika), `config/pricing.php` (cijene, preporuka), stranica "Plan i potrošnja" (`PlanAndUsage`) | **Nije bilo naplate pretplate**: plan dodjeljuje platform admin ručno, bez ikakve evidencije uplate. |
| **B. Naplata računa vlasnika** | vlasnik → ambulanta | `App\Domain\Billing\Payments\PaymentGateway` (+ `NullPaymentGateway`, za depozite), `Webhooks\PaymentWebhookController` (Stripe `payment_intent.*`, PayPal), `DepositService`, `config/deposits.php` | Iza flagova, fail-closed. **Nije dirano** (drugi tok, drugi merchant). |

## 2. Šta je dodano (sloj A)

```
PAYMENTS_DRIVER=manual|monri|stripe   (zadano: manual)
```

- **Zajednički sloj** `App\Domain\Billing\SubscriptionPayments\Gateway\*` (`PaymentGateway`, `PaymentGatewayManager`, `CheckoutSession`, `WebhookEvent`) i `SubscriptionPayments` kao JEDINO mjesto koje mijenja status uplate. Namjerno odvojen
  od postojećeg `Billing\Payments\PaymentGateway` (depoziti). **Fail-closed:** nepoznat driver ili driver bez ključeva/podataka (`isActive() === false`) vraća `null`; ništa se ne dodjeljuje.
- **`manual` (zadano):** nalog za uplatu (primalac iz `LEGAL_COMPANY_*`, `PAYMENTS_MANUAL_BANK_ACCOUNT`, poziv na broj = 10-cifrena referenca, rok `PAYMENTS_MANUAL_DUE_DAYS`). Aktivan tek kad su račun, naziv i adresa primaoca upisani.
  Org admin na "Plan i potrošnja" klikne **Plati plan** i dobija stranicu sa uputstvom; platform admin u `/platform` > **Uplate pretplate** klikne **Označi plaćeno** (obavezna napomena, audit `subscription_payment.confirm_manual`),
  a tek tada se ambulanti dodjeljuje plan (`organizations.plan_code`, `subscription_ends_at` +1 mjesec; ako isti plan još traje, produžava se od njegovog kraja). Podsjetnik: `subscription-payments:remind` (dnevno 09:00).
  Format poziva na broj prema modelu banke nije propisan **[PROVJERA]** sa bankom/računovodstvom.
- **`monri`:** kartice preko Monri WebPay-a sa VLASTITIM merchant nalogom platforme (`PAYMENTS_MONRI_*`), `digest = SHA-512(ključ + order_number + iznos + valuta)`, callback `authorization: WP3-callback-digest <SHA-512(ključ + tijelo)>` na
  `POST /api/webhooks/subscription-payments/monri`. **[PROVJERA]** nije provjereno naspram Monri sandboxa.
- **`stripe`:** Stripe Checkout (`mode=payment`, jednokratna uplata za mjesec dana, bez ponavljanja) preko postojećeg `stripe/stripe-php`; iznos i valuta iz internog naloga (`price_data`), `client_reference_id` = poziv na broj.
  Webhook `POST /api/webhooks/subscription-payments/stripe`, potpis provjerava biblioteka nad sirovim tijelom; `checkout.session.completed` (`payment_status=paid`) i `…async_payment_succeeded` = uplata, `…async_payment_failed` = neuspjeh.
  Ključevi `PAYMENTS_STRIPE_*` su VLASTITI ključevi platforme, odvojeni od postojećeg `STRIPE_WEBHOOK_SECRET` (naplata računa). **[PROVJERA]** nije probano naspram živog Stripe naloga.
- **Interni model** `subscription_payments` + `payment_webhook_events` (migracija `0150_01_01_000002`, FORCE RLS po `app.current_organization_id`; platform admin kroz `app.is_platform_admin`, platformski tokovi kroz `SystemContext`):
  status `pending|paid|failed|cancelled|refunded`, `driver`, `amount_minor`, `currency`, `reference_number` (jedinstven), `due_on`, `paid_at`, `confirmed_by_user_id`, `confirmation_note`, najviše jedan `pending` po ambulanti; idempotencija webhooka po `(driver, event_id)`.
- **Događaj `App\Domain\Billing\SubscriptionPayments\Events\PaymentConfirmed`** (`payment.confirmed`): nakon potvrde (ručne ili webhookom), izvan transakcije; samo identifikatori i iznos. **Hook za fiskalni sloj**: fiskalni račun za pretplatu
  je otvoreno pitanje (§4), pa slušalac NIJE povezan (fiskalni sloj ovog repoa sluša naplatu računa kroz `InvoiceFiscalObserver`, ne ovaj događaj).
- **Cijena nije izmišljena:** `PAYMENTS_SUBSCRIPTION_AMOUNT_<BASIC|STANDARD|GROUP>_MINOR` ima prednost, inače `price` iz `config/pricing.php` (preporuka vlasnika, nije konačna odluka) u valuti `PAYMENTS_SUBSCRIPTION_CURRENCY`; bez izvora nalog se ne izdaje.

## 3. Sigurnost

- Tajne samo iz env-a, ne u log; korisnik nikad ne vidi sirovu grešku provajdera. Povratak sa stranice procesora (`/billing/pretplata/rezultat/*`) nije dokaz uplate, samo obavijest.
- `confirmManually` odbija korisnika bez uloge `platform_admin`, praznu napomenu, nalog koji nije `manual` i nalog u nedozvoljenom stanju (nema dvostruke dodjele).
- Webhook: potpis nad sirovim tijelom; nevažeći → `400`; nepoznat/neaktivan driver ili driver bez webhooka → `404`; duplikat → `200 duplicate`; nepodudaran iznos/valuta → bez dodjele + audit `subscription_payment.amount_mismatch`.

## 4. Otvorena pitanja

- Fiskalni račun/račun za B2B pretplatu (slušati `payment.confirmed`): pravni/računovodstveni pregled.
- Ugovor i sandbox sa Monri/Stripe prije uključivanja. Povrat pretplate kroz provajdera nije implementiran (`refunded_amount_minor` je rezervisan). Obnova je ručna/jednokratna (nema ponavljajuće naplate).
- Cijene i planovi: vlasnik proizvoda (`config/pricing.php`, `config/plans.php`).
