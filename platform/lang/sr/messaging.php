<?php

// Owner messaging channels (spec 008). Texts are neutral: no clinical content, no animal names in login codes.
return [
    'otp' => [
        'text' => 'Moj Veterinar: vaš kod za prijavu je :code. Važi 10 minuta. Nikome ga ne dajte.',
        'subject' => 'Moj Veterinar: kod za prijavu',
    ],
    'chat' => [
        'linked' => 'Povezivanje je uspešno. Kodove za prijavu i podsetnike na termine ćete dobijati ovde. Za prekid pošaljite STOP.',
        'stopped' => 'Poruke su isključene. Za ponovno uključivanje zatražite novi link u ambulanti.',
        'invalid' => 'Link je istekao ili nije valjan. Zatražite novi u ambulanti.',
    ],
    'names' => [
        'telegram' => 'Telegram',
        'viber' => 'Viber',
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'mail' => 'E-pošta',
        'push' => 'Push obaveštenja',
    ],
    'admin' => [
        'nav' => 'Kanali poruka',
        'title' => 'Kanali za kodove i podsetnike',
        'intro' => 'Redosled je Telegram, Viber, WhatsApp, pa SMS (opciono). Kanale uključuje platforma; ovde ih za svoju ambulantu možete samo isključiti. Tajni ključevi se ovde nikada ne prikazuju.',
        'platform_on' => 'Platforma: spreman',
        'platform_off' => 'Platforma: nije uključen ili nije podešen',
        'enabled' => 'Uključeno za ambulantu',
        'saved' => 'Podešavanje je sačuvano.',
        'link_action' => 'Poveži kanal poruka',
        'link_channel' => 'Kanal',
        'link_title' => 'Link za povezivanje',
        'link_help' => 'Vlasnik otvara link (ili skenira QR) na svom telefonu. Link važi kratko i može se upotrebiti samo jednom. Prikazuje se samo sada.',
        'link_none' => 'Nijedan kanal za povezivanje nije dostupan. Platforma mora uključiti Telegram, Viber ili WhatsApp.',
        'link_unavailable' => 'Taj kanal nije dostupan.',
        'status_linked' => 'Povezan',
        'status_not_linked' => 'Nije povezan',
        'status_stopped' => 'Odjavljen (STOP)',
    ],
    'login_hint' => 'Kodovi stižu preko Telegrama, Vibera ili WhatsAppa ako ste ih povezali sa ambulantom. Ako nemate povezan kanal, zatražite u ambulanti link ili QR kod za povezivanje.',
];
