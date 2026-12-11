<?php

/**
 * Push obavijesti za vlasnički portal / mobilnu aplikaciju (FCM HTTP v1). ISKLJUČENO zadano.
 *
 * Uključivanje traži (nije kod): Firebase projekat i servisni nalog, potpisan DPA sa Google-om,
 * unos u DPIA i pregled teksta. Bez `PUSH_ENABLED=true` i kredencijala nema nijednog mrežnog poziva,
 * a rute za registraciju uređaja odgovaraju 404.
 *
 * PRIVATNOST: tekst je NEUTRALAN (bez imena, usluge, ambulante i vremena) jer se prikazuje na
 * zaključanom ekranu; sadržaj vlasnik vidi tek u aplikaciji.
 */
return [
    'enabled' => (bool) env('PUSH_ENABLED', false),

    'fcm' => [
        'project_id' => env('PUSH_FCM_PROJECT_ID'),
        'client_email' => env('PUSH_FCM_CLIENT_EMAIL'),
        // PEM privatni ključ servisnog naloga; u env-u se novi redovi pišu kao \n.
        'private_key' => env('PUSH_FCM_PRIVATE_KEY'),
        'timeout_seconds' => (int) env('PUSH_FCM_TIMEOUT', 10),
    ],
];
