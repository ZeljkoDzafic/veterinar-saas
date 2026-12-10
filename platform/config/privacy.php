<?php

return [
    // Rok između potvrde brisanja naloga vlasnika i stvarne anonimizacije (otkazivanje je moguće).
    // Dužina roka je NEPOTVRĐENA pravna odluka; zadano 14 dana, mijenja se bez koda.
    'deletion_grace_days' => (int) env('PRIVACY_DELETION_GRACE_DAYS', 14),

    // Važenje linka za potvrdu (jednokratan; izvršava se tek POST-om).
    'request_link_ttl_hours' => (int) env('PRIVACY_REQUEST_LINK_TTL_HOURS', 24),

    // Najviše zahtjeva po adresi u satu (tihi limit: odgovor ostaje isti).
    'requests_per_email_per_hour' => (int) env('PRIVACY_REQUESTS_PER_EMAIL_PER_HOUR', 3),

    // Čuvanje dokaza o zahtjevima nakon izvršenja (dani); red ne sadrži lične podatke.
    'request_row_retention_days' => 365,
];
