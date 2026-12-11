<?php

/**
 * Push obavijesti vlasničkoj aplikaciji (FCM HTTP v1). ISKLJUČENO zadano. Tokeni uređaja se čuvaju u
 * `owner_devices` (registracija: `POST /portal/devices`, 404 dok je isključeno); slanje ide kroz
 * `PushSender` (Null dok nije uključeno i podešeno, FcmPushSender inače).
 *
 * Uključivanje traži (nije kod): Firebase projekat i servisni nalog, potpisan DPA sa Google-om,
 * unos u DPIA i pregled teksta. PRIVATNOST: tekst je NEUTRALAN (zaključan ekran).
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
