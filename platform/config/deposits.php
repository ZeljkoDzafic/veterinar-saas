<?php

declare(strict_types=1);

/*
 * E-02 / ADR-0021: depoziti za termine i prepaid paketi usluga. Sve iza zastavice `deposits_packages`
 * (`DEPOSITS_PACKAGES_ENABLED`, zadano ISKLJUČENO) i entitlementa `deposits_packages` iz plana (D-01).
 *
 * NEMA CIJENA I NEMA FISKALNIH PRAVILA U KODU. Iznos depozita i cijena paketa su podešavanje ambulante (kolone
 * `services.deposit_*`, `service_packages.price`). Fiskalizacija se ovdje NE dira i ostaje fail-closed; fiskalni i PDV
 * tretman depozita/avansa i paketa je odluka/računovodstvo (NEPOTVRĐENO), vidi tasks.md E-02.
 *
 * Vrijednosti ispod su ZADANE MEHANIKE koje ambulanta može prepisati po usluzi; nisu propis ni preporuka.
 */
return [
    'enabled' => (bool) env('DEPOSITS_PACKAGES_ENABLED', false),

    // Plaćanje kroz provajdera: jedino 'null' (NullPaymentGateway, fail-closed) dok se ne odabere i ugovori provajder
    // (Monri / Stripe adapter implementira PaymentGateway interfejs; ključevi nikad u repou).
    'gateway' => env('DEPOSITS_GATEWAY', 'null'),

    'deposit' => [
        // Rok uplate (sati od rezervacije) kad usluga nema svoj `deposit_due_hours`.
        'due_hours' => (int) env('DEPOSIT_DUE_HOURS', 24),
        // Puni povrat ako je otkazano najmanje toliko sati prije termina, kad usluga nema `deposit_refund_hours`.
        'refund_hours' => (int) env('DEPOSIT_REFUND_HOURS', 24),
        // Istekao nenaplaćen depozit otkazuje termin koji je još `requested`/`held` (potvrđeni termin se ne dira).
        'expire_cancels_appointment' => (bool) env('DEPOSIT_EXPIRE_CANCELS', true),
    ],

    // Povrat: kad je novac vraćen, vodi se NACRT kreditne note kao zapis stanja (nikad se ne izdaje, ne fiskalizuje i ne
    // isplaćuje sam; format broja, PDV i fiskalni tretman su odluka računovodstva, NEPOTVRĐENO).
    'refund' => [
        'credit_note_draft' => (bool) env('DEPOSIT_CREDIT_NOTE_DRAFT', true),
    ],

    'package' => [
        // Pravila povrata (konfiguracija, ne propis): povrat samo neiskorištenih seansi, srazmjerno plaćenom iznosu,
        // unutar roka od kupovine. Paket može prepisati `refundable` i `refund_window_days`.
        'refund_window_days' => (int) env('PACKAGE_REFUND_WINDOW_DAYS', 14),
        'refund_mode' => 'proportional_unused',
        // Nepojavljivanje troši seansu paketa (otkazan termin je vraća). Zadano da; ambulanta može vratiti seansu ručno.
        'no_show_consumes_session' => (bool) env('PACKAGE_NO_SHOW_CONSUMES', true),
        // Pri zakazivanju se seansa aktivnog paketa koji pokriva uslugu iskorištava sama (otkazivanje je vraća), a termin
        // pokriven paketom ne traži depozit. Isključi sa false ako ambulanta želi ručno iskorištavanje.
        'auto_redeem' => (bool) env('PACKAGE_AUTO_REDEEM', true),
    ],
];
