<?php

return [
    'meta_title' => 'Kako radi Moj Veterinar: koraci za ordinaciju i vlasnika',
    'meta_description' => 'Korak po korak: kako ordinacija vodi kartone i vakcinacije, a vlasnik ljubimca ili farmer pronalazi ordinaciju, prati karton i zakazuje termin.',
    'og_image_alt' => 'Moj Veterinar',
    'eyebrow' => 'Kako radi',
    'title' => 'Korak po korak, za ordinaciju i za vlasnika',
    'lead' => 'Moj Veterinar ima dva ulaza: panel za osoblje ordinacije i portal za vlasnike ljubimaca i farmere. Izaberite svoj i pogledajte kako izgleda rad, sa ekranima iz demo okruženja.',
    'demo_note' => 'Svi ekrani su iz demo okruženja sa izmišljenim podacima.',
    'jump_label' => 'Izaberite publiku',
    'step' => 'Korak :n',
    'audience_practice' => 'Za ordinacije',
    'audience_owner' => 'Za vlasnike i farmere',

    'practice' => [
        'title' => 'Za veterinarsku ordinaciju',
        'lead' => 'Osoblje radi u panelu na adresi /practice: pacijenti, vakcinacije, termini i klinički zapisi na jednom mjestu.',
        'steps' => [
            ['title' => 'Prijavite se kao osoblje', 'text' => 'Prijava je na adresi /practice. U produkciji se pored lozinke traži i drugi korak: kod poslat e-mailom, uz mogućnost aplikacije za provjeru (TOTP).', 'alt' => 'Ekran za prijavu osoblja u panel ordinacije'],
            ['title' => 'Upišite vlasnika i pacijenta', 'text' => 'Za pacijenta unosite vlasnika, ime, vrstu i pasminu, pol, datum rođenja, mikročip i broj pasoša, a po potrebi i težinu i medicinska upozorenja.', 'alt' => 'Obrazac za unos novog pacijenta sa poljima za vlasnika, ime, vrstu i mikročip'],
            ['title' => 'Pronađite pacijenta', 'text' => 'Lista pacijenata ima pretragu i filtere. Iz nje otvarate karton ili uređujete podatke životinje.', 'alt' => 'Lista pacijenata sa pretragom, vrstom, mikročipom i statusom'],
            ['title' => 'Pratite rokove vakcinacija', 'text' => 'Nadzorna ploča prikazuje raspored vakcinacija: rokove u narednih 60 dana i zakašnjenja. Iz menija otvarate kalendar termina, preglede, kliničke zapise i vakcinacije.', 'alt' => 'Nadzorna ploča sa rasporedom vakcinacija i menijem panela'],
        ],
    ],

    'owner' => [
        'title' => 'Za vlasnike ljubimaca i farmere',
        'lead' => 'Portal radi u pregledniku i može se dodati na početni ekran telefona. Farmeri u istom portalu vide gazdinstva, karence i uzorke koje je upisala njihova ordinacija.',
        'steps' => [
            ['title' => 'Pronađite ordinaciju', 'text' => 'Imenik prikazuje veterinarske ustanove po gradu, vrsti ustanove i vrsti životinja, uz filtere za hitnu službu i rad vikendom.', 'alt' => 'Imenik veterinarskih ustanova sa filterima i tri primjera ustanova'],
            ['title' => 'Prijavite se u portal', 'text' => 'Unesite broj telefona koji ste dali ordinaciji pa dobijete kod, ili se prijavite e-mailom i lozinkom nakon registracije.', 'alt' => 'Ekran za prijavu u portal za vlasnike sa poljima za e-mail, lozinku i broj telefona'],
            ['title' => 'Pregledajte karton ljubimca', 'text' => 'Iskaznica ljubimca, vakcinacije sa datumom i sljedećim rokom, dehelmintizacije, posjete i nalazi. Isto pravilo važi i za grla i stada: vidite ono što ordinacija upiše.', 'alt' => 'Karton ljubimca u portalu sa osnovnim podacima i spiskom vakcinacija'],
            ['title' => 'Zakažite termin', 'text' => 'Izaberite ljubimca, uslugu i datum, pa pogledajte slobodne termine. U hitnom slučaju prvo pozovite ordinaciju.', 'alt' => 'Obrazac za zakazivanje termina sa izborom ljubimca, usluge i datuma'],
        ],
    ],

    'video_soon' => 'Video uskoro',
    'video_soon_text' => 'Video-uputstvo se priprema. Do tada pogledajte korake iznad.',
    'video_play' => 'Pusti video: :title',
    'video_privacy' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu YouTube.',
    'video_transcript' => 'Transkript videa',
    'video_noscript' => 'Otvori video na servisu YouTube',
    'video_heading' => 'Pogledajte za minut',
    'video_title' => 'Video: kako radi Moj Veterinar',
    'video_privacy_wistia' => 'Video se učitava tek kad kliknete. Do tada se ništa ne šalje servisu Wistia.',
    'video_noscript_wistia' => 'Otvori video na servisu Wistia',
    'video_music' => 'Muzika: ":track" (skraćeno) Kevin MacLeod (incompetech.com), CC BY 4.0',

    'cta_title' => 'Spremni da počnete?',
    'cta_lead' => 'Osoblje se prijavljuje u panel, vlasnici u portal. Ordinaciju koja nije u imeniku možete dodati zahtjevom.',
    'cta_practice' => 'Prijava za osoblje',
    'cta_practice_add' => 'Dodaj ordinaciju u imenik',
    'cta_owner' => 'Otvori moj portal',
    'cta_owner_find' => 'Pronađi veterinara',

    'faq_title' => 'Česta pitanja',
    'faq' => [
        ['q' => 'Moram li instalirati aplikaciju?', 'a' => 'Ne. Portal za vlasnike radi u pregledniku. Ako želite brži pristup, može se dodati na početni ekran telefona.'],
        ['q' => 'Kako se prijavljujem kao vlasnik?', 'a' => 'Brojem telefona koji ste dali ordinaciji: kod stiže kanalom koji ordinacija ima podešen. Nakon registracije možete koristiti i e-mail i lozinku.'],
        ['q' => 'Stižu li podsjetnici na vakcinaciju bez mog pristanka?', 'a' => 'Ne. Podsjetnik stiže prije roka, uz pristanak vlasnika.'],
        ['q' => 'Šta je sa gazdinstvima i stokom?', 'a' => 'Portal ima dio za gazdinstva, karence i uzorke. Podatke upisuje ordinacija, pa je dio prazan dok ih ne upiše.'],
        ['q' => 'Mogu li zatražiti izvoz ili brisanje svojih podataka?', 'a' => 'Da, na posebnoj stranici, bez prijave. Stranica je ovdje: :link.'],
        ['q' => 'Ordinacije nema u imeniku ili su podaci netačni. Šta da radim?', 'a' => 'Na stranici ordinacije možete poslati ispravku ili zahtjev za preuzimanje profila, a novu ordinaciju dodajete zahtjevom.'],
        ['q' => 'Da li portal zamjenjuje veterinara?', 'a' => 'Ne. Pregled u portalu je informativan i ne zamjenjuje savjet veterinara. U hitnom slučaju prvo pozovite ordinaciju.'],
    ],
    'faq_privacy_link' => 'Moji podaci',
    'languages' => 'Jezik',
];
