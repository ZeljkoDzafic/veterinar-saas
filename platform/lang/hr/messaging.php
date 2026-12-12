<?php

// Owner messaging channels (spec 008). Texts are neutral: no clinical content, no animal names in login codes.
return [
    'otp' => [
        'text' => 'Moj Veterinar: vaš kod za prijavu je :code. Vrijedi 10 minuta. Nikome ga ne dajte.',
        'subject' => 'Moj Veterinar: kod za prijavu',
    ],
    'chat' => [
        'linked' => 'Povezivanje je uspjelo. Kodove za prijavu i podsjetnike na termine primat ćete ovdje. Za prekid pošaljite STOP.',
        'stopped' => 'Poruke su isključene. Za ponovno uključivanje zatražite novu poveznicu u ambulanti.',
        'invalid' => 'Poveznica je istekla ili nije valjana. Zatražite novu u ambulanti.',
    ],
    'names' => [
        'telegram' => 'Telegram',
        'viber' => 'Viber',
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'mail' => 'E-pošta',
        'push' => 'Push obavijesti',
    ],
    'admin' => [
        'nav' => 'Kanali poruka',
        'title' => 'Kanali za kodove i podsjetnike',
        'intro' => 'Redoslijed je Telegram, Viber, WhatsApp, pa SMS (neobavezno). Kanale uključuje platforma; ovdje ih za svoju ambulantu možete samo isključiti. Tajni ključevi se ovdje nikada ne prikazuju.',
        'platform_on' => 'Platforma: spreman',
        'platform_off' => 'Platforma: nije uključen ili nije postavljen',
        'enabled' => 'Uključeno za ambulantu',
        'saved' => 'Postavka je spremljena.',
        'link_action' => 'Poveži kanal poruka',
        'link_channel' => 'Kanal',
        'link_title' => 'Poveznica za povezivanje',
        'link_help' => 'Vlasnik otvara poveznicu (ili skenira QR) na svom telefonu. Poveznica vrijedi kratko i može se upotrijebiti samo jednom. Prikazuje se samo sada.',
        'link_none' => 'Nijedan kanal za povezivanje nije dostupan. Platforma mora uključiti Telegram, Viber ili WhatsApp.',
        'link_unavailable' => 'Taj kanal nije dostupan.',
        'status_linked' => 'Povezan',
        'status_not_linked' => 'Nije povezan',
        'status_stopped' => 'Odjavljen (STOP)',
    ],
    'login_hint' => 'Kodovi stižu preko Telegrama, Vibera ili WhatsAppa ako ste ih povezali s ambulantom. Ako nemate povezan kanal, zatražite u ambulanti poveznicu ili QR kod za povezivanje.',
];
