<?php

return [
    'meta_title' => 'Kako radi Moj Veterinar: koraci za ordinaciju i vlasnika',
    'meta_description' => 'Korak po korak: kako ordinacija vodi kartone i cijepljenja, a vlasnik ljubimca ili poljoprivrednik pronalazi ordinaciju, prati karton i zakazuje termin.',
    'og_image_alt' => 'Moj Veterinar',
    'eyebrow' => 'Kako radi',
    'title' => 'Korak po korak, za ordinaciju i za vlasnika',
    'lead' => 'Moj Veterinar ima dva ulaza: panel za osoblje ordinacije i portal za vlasnike ljubimaca i poljoprivrednike. Odaberite svoj i pogledajte kako izgleda rad, s ekranima iz demo okruženja.',
    'demo_note' => 'Svi ekrani su iz demo okruženja s izmišljenim podacima.',
    'jump_label' => 'Odaberite publiku',
    'step' => 'Korak :n',
    'audience_practice' => 'Za ordinacije',
    'audience_owner' => 'Za vlasnike i poljoprivrednike',

    'practice' => [
        'title' => 'Za veterinarsku ordinaciju',
        'lead' => 'Osoblje radi u panelu na adresi /practice: pacijenti, cijepljenja, termini i klinički zapisi na jednom mjestu.',
        'steps' => [
            ['title' => 'Prijavite se kao osoblje', 'text' => 'Prijava je na adresi /practice. U produkciji se pored lozinke traži i drugi korak: kod poslan e-poštom, uz mogućnost korištenja aplikacije za provjeru (TOTP).', 'alt' => 'Ekran za prijavu osoblja u panel ordinacije'],
            ['title' => 'Upišite vlasnika i pacijenta', 'text' => 'Za pacijenta unosite vlasnika, ime, vrstu i pasminu, pol, datum rođenja, mikročip i broj pasoša, a po potrebi i težinu i medicinska upozorenja.', 'alt' => 'Obrazac za unos novog pacijenta s poljima za vlasnika, ime, vrstu i mikročip'],
            ['title' => 'Pronađite pacijenta', 'text' => 'Popis pacijenata ima pretragu i filtere. Iz njega otvarate karton ili uređujete podatke životinje.', 'alt' => 'Popis pacijenata s pretragom, vrstom, mikročipom i statusom'],
            ['title' => 'Pratite rokove cijepljenja', 'text' => 'Nadzorna ploča prikazuje raspored cijepljenja: rokove u sljedećih 60 dana i kašnjenja. Iz menija otvarate kalendar termina, preglede, kliničke zapise i cijepljenja.', 'alt' => 'Nadzorna ploča s rasporedom cijepljenja i menijem panela'],
        ],
    ],

    'owner' => [
        'title' => 'Za vlasnike ljubimaca i poljoprivrednike',
        'lead' => 'Portal radi u pregledniku i može se dodati na početni ekran telefona. Poljoprivrednici u istom portalu vide gospodarstva, karence i uzorke koje je upisala njihova ordinacija.',
        'steps' => [
            ['title' => 'Pronađite ordinaciju', 'text' => 'Imenik prikazuje veterinarske ustanove po gradu, vrsti ustanove i vrsti životinja, uz filtere za hitnu službu i rad vikendom.', 'alt' => 'Imenik veterinarskih ustanova s filterima i tri primjera ustanova'],
            ['title' => 'Prijavite se u portal', 'text' => 'Unesite broj telefona koji ste dali ordinaciji pa dobivate kod, ili se prijavite e-poštom i lozinkom nakon registracije.', 'alt' => 'Ekran za prijavu u portal za vlasnike s poljima za e-mail, lozinku i broj telefona'],
            ['title' => 'Pregledajte karton ljubimca', 'text' => 'Iskaznica ljubimca, cijepljenja s datumom i sljedećim rokom, dehelmintizacije, posjete i nalazi. Isto vrijedi za grla i stada: vidite ono što ordinacija upiše.', 'alt' => 'Karton ljubimca u portalu s osnovnim podacima i popisom cijepljenja'],
            ['title' => 'Zakažite termin', 'text' => 'Odaberite ljubimca, uslugu i datum, pa pogledajte slobodne termine. U hitnom slučaju prvo pozovite ordinaciju.', 'alt' => 'Obrazac za zakazivanje termina s izborom ljubimca, usluge i datuma'],
        ],
    ],

    'video_soon' => 'Video uskoro',
    'video_soon_text' => 'Video-upute se pripremaju. Do tada pogledajte korake iznad.',
    'video_play' => 'Pokreni video: :title',
    'video_privacy' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu YouTube.',
    'video_transcript' => 'Prijepis videa',
    'video_noscript' => 'Otvori video na servisu YouTube',
    'video_heading' => 'Pogledajte u minuti',
    'video_title' => 'Video: kako radi Moj Veterinar',
    'video_privacy_wistia' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu Wistia.',
    'video_noscript_wistia' => 'Otvori video na servisu Wistia',
    'video_music' => 'Glazba: ":track" (skraćeno) Kevin MacLeod (incompetech.com), CC BY 4.0',

    'cta_title' => 'Spremni za početak?',
    'cta_lead' => 'Osoblje se prijavljuje u panel, vlasnici u portal. Ordinaciju koja nije u imeniku možete dodati zahtjevom.',
    'cta_practice' => 'Prijava za osoblje',
    'cta_practice_add' => 'Dodaj ordinaciju u imenik',
    'cta_owner' => 'Otvori moj portal',
    'cta_owner_find' => 'Pronađi veterinara',

    'faq_title' => 'Česta pitanja',
    'faq' => [
        ['q' => 'Moram li instalirati aplikaciju?', 'a' => 'Ne. Portal za vlasnike radi u pregledniku. Ako želite brži pristup, može se dodati na početni ekran telefona.'],
        ['q' => 'Kako se prijavljujem kao vlasnik?', 'a' => 'Brojem telefona koji ste dali ordinaciji: kod stiže kanalom koji ordinacija ima postavljen. Nakon registracije možete koristiti i e-mail i lozinku.'],
        ['q' => 'Stižu li podsjetnici na cijepljenje bez moje privole?', 'a' => 'Ne. Podsjetnik stiže prije roka, uz privolu vlasnika.'],
        ['q' => 'Što je s gospodarstvima i stokom?', 'a' => 'Portal ima dio za gospodarstva, karence i uzorke. Podatke upisuje ordinacija, pa je dio prazan dok ih ne upiše.'],
        ['q' => 'Mogu li zatražiti izvoz ili brisanje svojih podataka?', 'a' => 'Da, na posebnoj stranici, bez prijave. Stranica je ovdje: :link.'],
        ['q' => 'Ordinacije nema u imeniku ili su podaci netočni. Što da radim?', 'a' => 'Na stranici ordinacije možete poslati ispravak ili zahtjev za preuzimanje profila, a novu ordinaciju dodajete zahtjevom.'],
        ['q' => 'Zamjenjuje li portal veterinara?', 'a' => 'Ne. Pregled u portalu je informativan i ne zamjenjuje savjet veterinara. U hitnom slučaju prvo pozovite ordinaciju.'],
    ],
    'faq_privacy_link' => 'Moji podaci',
    'languages' => 'Jezik',
];
