<?php

// STROJNI PRIJEVOD: izvedeno iz srpskog zamjenom riječi i hrvatskom terminologijom; nije jezički ni pravno pregledano [ČEKA PRAVNI PREGLED].

return [
    'banner_title' => 'Nacrt dokumenta, nije pravno pregledan',
    'banner_text' => 'Ovaj tekst je radna verzija i ne smije se smatrati konačnim pravnim dokumentom. Dijelovi označeni sa :pending čekaju advokata.',
    'nav_label' => 'Pravne informacije',
    'nav' => [
        'terms' => 'Uvjeti korištenja',
        'privacy' => 'Politika privatnosti',
        'cookies' => 'Politika kolačića',
        'dpa' => 'Obrada podataka',
        'imprint' => 'Pravne informacije',
        'request' => 'Zahtjev za podatke',
    ],
    'footer_label' => 'Pravno',
    'languages' => 'Jezici',
    'version_line' => 'Verzija dokumenta: :version (nacrt). Ažurirano: :date.',
    'register_accept' => 'Prihvatam :terms i potvrđujem da sam pročitao/la :privacy.',
    'register_accept_terms' => 'uvjete korištenja',
    'register_accept_privacy' => 'politiku privatnosti',
    'register_required' => 'Za nastavak je potrebno prihvatiti uvjete korištenja i politiku privatnosti.',
    'register_version' => 'Verzija dokumenata: :version.',
    'admin_warning' => 'Pravni tekstovi su nacrt i nisu pravno pregledani (LEGAL_REVIEWED=false). Ne objavljivati proizvod javno dok advokat ne odobri tekstove.',
    'processors' => [
        'head' => ['Naziv', 'Svrha', 'Kategorije podataka', 'Lokacija obrade', 'Uloga'],
        'type_processor' => 'Podizvršitelj obrade',
        'type_authority' => 'Primatelj po zakonu (organ vlasti)',
        'none' => 'Nema uključenih dodatnih servisa.',
        'note' => 'Popis se generira iz servisa koji su u ovoj instalaciji stvarno uključeni i postavljeni; isključeni kanali i pružatelji se ne navode. Lokacije obrade su pretpostavke koje se potvrđuju prije objave i prilažu se uz ugovor o obradi :pending',
    ],
    'cookies' => [
        'head' => ['Naziv', 'Svrha', 'Trajanje', 'Vrsta'],
        'session' => [
            'purpose' => 'Održava prijavu (osoblje, vlasnik) i izabrani jezik prikaza.',
            'type' => 'Neophodan (sesija)',
        ],
        'xsrf' => [
            'purpose' => 'Zaštita obrazaca od lažnih zahtjeva (CSRF).',
            'type' => 'Neophodan (sigurnost)',
        ],
        'theme' => [
            'purpose' => 'Pamti izbor svijetle ili tamne teme u pregledniku. Ne šalje se serveru.',
            'type' => 'Funkcionalan (lokalno skladište)',
        ],
        'pwa' => [
            'purpose' => 'Offline keš aplikacije (PWA). Privatni sadržaj se briše pri odjavi.',
            'type' => 'Neophodan za offline rad (lokalno skladište)',
        ],
        'lang' => [
            'purpose' => 'Pamti izabrani jezik.',
            'type' => 'Funkcionalan',
        ],
    ],
    'company' => [
        'name' => 'Naziv',
        'address' => 'Adresa',
        'id_number' => 'JIB / matični broj',
        'vat_number' => 'PDV broj',
        'registration' => 'Registracija',
        'representative' => 'Odgovorno lice',
        'email' => 'E-pošta',
        'phone' => 'Telefon',
        'privacy_email' => 'Kontakt za zaštitu podataka i zahtjeve',
    ],
    'request' => [
        'kind' => 'Vrsta zahtjeva',
        'kinds' => [
            'access' => 'Pristup mojim podacima',
            'rectification' => 'Ispravka podataka',
            'erasure' => 'Brisanje podataka',
            'objection' => 'Prigovor na obradu',
            'other' => 'Drugo',
        ],
        'name' => 'Ime i prezime',
        'contact' => 'E-pošta za odgovor',
        'details' => 'Opis zahtjeva (bez zdravstvenih podataka i bez lozinki)',
        'submit' => 'Pošalji zahtjev',
        'sent' => 'Zahtjev je poslat. Odgovor stiže na navedenu e-adresu.',
        'no_email' => 'Kontakt adresa za zahtjeve još nije postavljena (LEGAL_PRIVACY_EMAIL). Do tada se obratite licu navedenom na stranici Pravne informacije :pending',
    ],
    'inventory' => [
        'head' => ['Kategorija podataka', 'Svrha', 'Pravni osnov', 'Rok čuvanja'],
        'rows' => [
            [
                'Vlasnik: ime, telefon, e-pošta, adresa, podaci o gazdinstvu',
                'Pružanje usluge ambulante, termini, obavještenja',
                'Izvršenje ugovora; osnov za svaku svrhu potvrđuje advokat :pending',
                'Dok postoji evidencija u ambulanti; po zahtjevu za brisanje račun se anonimizuje nakon :grace dana, a kartoni i računi ostaju kod ambulante prema propisima :pending',
            ],
            [
                'Životinja: vrsta, rasa, mikročip, vakcine, nalazi, recepti, karence, klinički karton',
                'Zdravstvena evidencija životinje (ambulanta)',
                'Izvršenje ugovora, zakonske obaveze ambulante :pending',
                'Određuju veterinarski propisi :pending',
            ],
            [
                'Privole vlasnika (npr. dijeljenje kartona između ambulanti)',
                'Dokaz privole i njenog roka',
                'Privola vlasnika',
                'Do isteka ili opoziva; zapis o privole se čuva kao dokaz :pending',
            ],
            [
                'Marketinške privole (rođendanska čestitka, podsjetnik za kontrolu) sa verzijom teksta i vrijemenom',
                'Marketing ambulante, samo uz privolu',
                'Privola',
                'Do opoziva; zapis o opozivu se čuva kao dokaz :pending',
            ],
            [
                'Povezani kanali poruka (Telegram, Viber, WhatsApp ID, broj telefona), tokeni uređaja za push',
                'Kodovi za prijavu i podsjetnici za termine',
                'Privola po kanalu / izvršenje ugovora',
                'Do odvezivanja kanala ili brisanja računa; token za povezivanje važi :link_minutes min',
            ],
            [
                'Jednokratni kodovi za prijavu',
                'Prijava vlasnika',
                'Izvršenje ugovora, legitimni interes (sigurnostnost) :pending',
                'Kratko; kod je heširan, istekao i ograničen brojem pokušaja',
            ],
            [
                'Zapisnik pristupa (audit) sa vrijemenom, korisnikom i akcijom; nikad anamneza ni tokeni',
                'Bezbednost i dokaz o pristupu',
                'Legitimni interes, zakonske obaveze :pending',
                'Rok nije definisan u kodu :pending',
            ],
            [
                'Račun osoblja ambulante: ime, e-pošta, uloge, drugi faktor (e-pošta kod, opciono TOTP)',
                'Pristup panelu ambulante',
                'Izvršenje ugovora sa ambulantom, legitimni interes (sigurnostnost)',
                'Trajanje ugovora; nakon toga :pending',
            ],
            [
                'Javni profil ustanove u imeniku (naziv, adresa, kontakt, radno vrijeme); koordinate lokacije u hitnom toku se ne čuvaju',
                'Javni imenik veterinarskih ustanova',
                'Legitimni interes :pending',
                'Do ispravke ili uklanjanja; uklanjanje sakriva profil odmah',
            ],
            [
                'Javni profil ljubimca (QR): ime, vrsta, rasa, boja, mikročip, ime i grad vlasnika, telefon',
                'Pronalazak izgubljenog ljubimca',
                'Privola vlasnika :pending',
                'Dok je token važeći; prijava izgubljenog ljubimca je javna :lost_days dana',
            ],
            [
                'Zahtjevi za brisanje/izvoz računa vlasnika (red bez osobnih podataka)',
                'Dokaz o izvršenju zahtjeva',
                'Zakonska obaveza / legitimni interes :pending',
                ':row_days dana nakon izvršenja',
            ],
            [
                'Brojači kvota e-pošte (bez primatelja i sadržaja)',
                'Rad rotacije pružatelja e-pošte',
                'Legitimni interes',
                '400 dana (podrazumevano postavke)',
            ],
        ],
    ],
    'sub' => [
        'hetzner' => [
            'name' => 'Hetzner Online GmbH',
            'purpose' => 'Hosting servera i baze podataka',
            'data' => 'Svi podaci aplikacije',
            'location' => 'Njemačka ili Finska (zavisi od regije na kojoj je postavljen sustav) [PROVJERA lokacije]',
        ],
        'cloudflare' => [
            'name' => 'Cloudflare, Inc.',
            'purpose' => 'DNS, proxy i zaštita saobraćaja',
            'data' => 'IP adresa, tehnički podaci o saobraćaju',
            'location' => 'Globalna mreža, SAD [PROVJERA lokacije]',
        ],
        'brevo' => [
            'name' => 'Brevo (Sendinblue SAS)',
            'purpose' => 'Slanje e-pošte (kodovi za prijavu, obavještenja)',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Francuska, EU [PROVJERA lokacije]',
        ],
        'resend' => [
            'name' => 'Resend, Inc.',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'SAD (moguć EU region) [PROVJERA lokacije]',
        ],
        'mailjet' => [
            'name' => 'Mailjet (Sinch)',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Francuska, EU [PROVJERA lokacije]',
        ],
        'sendpulse' => [
            'name' => 'SendPulse',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'mailtrap' => [
            'name' => 'Mailtrap',
            'purpose' => 'Slanje e-pošte (produkcijski račun)',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'smtp_other' => [
            'name' => 'SMTP pružatelj (postavljen u okruženju)',
            'purpose' => 'Slanje e-pošte',
            'data' => 'E-adresa, sadržaj poruke',
            'location' => 'Zavisi od pružatelja [PROVJERA lokacije]',
        ],
        'telegram' => [
            'name' => 'Telegram Messenger',
            'purpose' => 'Poruke preko Telegram bota (samo uz povezan račun)',
            'data' => 'Telegram ID, sadržaj poruke',
            'location' => 'Više regija [PROVJERA lokacije]',
        ],
        'viber' => [
            'name' => 'Viber Media S.à r.l. (Rakuten)',
            'purpose' => 'Poruke preko Viber računa (samo uz povezan račun)',
            'data' => 'Viber ID, sadržaj poruke',
            'location' => 'Luksemburg, Japan [PROVJERA lokacije]',
        ],
        'whatsapp' => [
            'name' => 'Meta Platforms (WhatsApp Business)',
            'purpose' => 'Poruke preko WhatsApp-a (odobreni šabloni)',
            'data' => 'Broj telefona, sadržaj poruke',
            'location' => 'Irska, SAD [PROVJERA lokacije]',
        ],
        'infobip' => [
            'name' => 'Infobip',
            'purpose' => 'SMS poruke',
            'data' => 'Broj telefona, tekst poruke',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'fcm' => [
            'name' => 'Google (Firebase Cloud Messaging)',
            'purpose' => 'Push obavještenja u mobilnoj aplikaciji',
            'data' => 'Token uređaja, naslov i tekst obavještenja',
            'location' => 'SAD, globalno [PROVJERA lokacije]',
        ],
        'anthropic' => [
            'name' => 'Anthropic, PBC',
            'purpose' => 'AI nacrt bilješke (samo ako ga je ustanova uključila)',
            'data' => 'Tekst diktata ili bilješke koji korisnik pošalje',
            'location' => 'SAD [PROVJERA lokacije]',
        ],
        'payments' => [
            'name' => 'Provajder plaćanja (postavljen u okruženju)',
            'purpose' => 'Kartična plaćanja (depoziti, paketi)',
            'data' => 'Iznos, referenca računa',
            'location' => 'Nije potvrđeno [PROVJERA lokacije]',
        ],
        'fiscal_fbi' => [
            'name' => 'Poreska uprava FBiH (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'BiH',
        ],
        'fiscal_rs' => [
            'name' => 'Poreska uprava Republike Srpske (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'BiH',
        ],
        'fiscal_serbia' => [
            'name' => 'Poreska uprava Srbije (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'Srbija',
        ],
        'fiscal_mk' => [
            'name' => 'Uprava za javne prihode Sjeverne Makedonije (fiskalizacija)',
            'purpose' => 'Prijem fiskalnih računa po zakonu',
            'data' => 'Podaci o računu (neutralni nazivi stavki)',
            'location' => 'Sjeverna Makedonija',
        ],
    ],
    'pages' => [
        'terms' => [
            'title' => 'Uvjeti korištenja',
            'lead' => 'Uvjeti za korištenje platforme Moj Veterinar (ambulante, vlasnici životinja, javni imenik). Radna verzija; klauzule označene :pending piše i potvrđuje advokat.',
            'sections' => [
                [
                    'h' => '1. Ko smo i šta nudimo',
                    'p' => [
                        'Platformu izdaje :company (podaci na stranici Pravne informacije). Moj Veterinar je softver za veterinarske ambulante (klinički karton, termini, računi), portal za vlasnike životinja i javni imenik veterinarskih ustanova.',
                        'Platforma nije pružalac veterinarskih usluga i ne daje dijagnoze. Kliničku odluku donosi licencirani veterinar.',
                    ],
                ],
                [
                    'h' => '2. Račun i prijava',
                    'p' => [
                        'Osoblje ambulante se prijavljuje na /practice uz drugi faktor (kod e-poštom, opciono TOTP). Vlasnik životinje se prijavljuje jednokratnim kodom koji stiže prvim dostupnim kanalom (Telegram, Viber, WhatsApp, SMS ili e-pošta, samo kanali koji su uključeni) i može postaviti lozinku. Čuvajte pristupne podatke; odgovorni ste za aktivnosti na svom računu.',
                    ],
                ],
                [
                    'h' => '3. Ambulante (poslovni korisnici)',
                    'p' => [
                        'Ambulanta je voditelj obrade (voditelj obrade) podacima svojih klijenata i pacijenata i odgovorna je za zakonitost obrade, točnost kartona, obavještavanje vlasnika i stručnu odgovornost. Platforma je u tom odnosu izvršitelj obrade; pogledajte Obrada podataka. :pending',
                    ],
                ],
                [
                    'h' => '4. Termini i otkazivanje',
                    'p' => [
                        'Pravila termina određuje ambulanta. Vlasnik može otkazati termin preko portala najkasnije :cancel_hours h prije početka (postavke platforme; ambulanta može uvesti dodatna pravila).',
                    ],
                ],
                [
                    'h' => '5. Depoziti, paketi i plaćanja',
                    'p' => [
                        'Depoziti i paketi usluga postoje samo ako ih je ambulanta uključila. Uvjeti plaćanja, povraćaj, potrošačka prava i fiskalni računi zavise od ambulante i važećih propisa. :pending',
                    ],
                ],
                [
                    'h' => '6. Javni imenik',
                    'p' => [
                        'Imenik sadrži javno dostupne poslovne podatke ustanova. Profil koji ustanova nije preuzela označen je kao nepotvrđen. Ustanova može preuzeti profil, tražiti ispravku ili uklanjanje (vidi Politiku privatnosti, odeljak o imeniku).',
                    ],
                ],
                [
                    'h' => '7. Hitni slučajevi',
                    'p' => [
                        'Platforma nije hitna služba. U hitnom slučaju odmah nazovite telefon najbliže ambulante; telefon se prikazuje prije bilo kojeg koraka zakazivanja.',
                    ],
                ],
                [
                    'h' => '8. AI funkcije',
                    'p' => [
                        'Nacrt bilješke pomoću veštačke inteligencije je isključen zadano i dostupan samo ambulantama koje ga uključe. Nacrt nije dijagnoza, a sadržaj potvrđuje veterinar.',
                    ],
                ],
                [
                    'h' => '9. Zabranjena upotreba',
                    'p' => [
                        'Zabranjeni su neovlašćen pristup, zaobilaženje zaštite, upis tuđih podataka bez ovlašćenja, slanje neželjenih poruka i svaka upotreba protivna propisima.',
                    ],
                ],
                [
                    'h' => '10. Cene i pretplata ambulanti',
                    'p' => [
                        'Cene, probni period, otkazivanje i povraćaj za ambulante određuju se ugovorom ili ponudom. :pending',
                    ],
                ],
                [
                    'h' => '11. Odgovornost i ograničenja',
                    'p' => [
                        'Ograničenja odgovornosti, dostupnost usluge i odgovornost za fiskalne i druge greške uređuje advokat. :pending',
                    ],
                ],
                [
                    'h' => '12. Izmjene uvjeta',
                    'p' => [
                        'Uvjete možemo mijenjati; važeća verzija je :version. O bitnim izmjenama obavještavamo korisnike. :pending',
                    ],
                ],
                [
                    'h' => '13. Mjerodavno pravo i nadležnost',
                    'p' => [
                        'Mjerodavno pravo, nadležni sud i potrošački propisi određuju se uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '14. Kontakt',
                    'p' => ['Podaci o izdavaocu i kontakt su na stranici Pravne informacije.'],
                ],
            ],
        ],
        'privacy' => [
            'title' => 'Politika privatnosti',
            'lead' => 'Kako Moj Veterinar obrađuje osobne podatke vlasnika životinja, osoblja ambulanti i posjetilaca. Radna verzija; klauzule označene :pending potvrđuje advokat.',
            'sections' => [
                [
                    'h' => '1. Ko je voditelj obrade, a ko izvršitelj obrade',
                    'p' => [
                        'Za podatke o vlasnicima i životinjama u kartonu ambulante, voditelj obrade (voditelj obrade) je ambulanta, a :company je izvršitelj obrade koji ih obrađuje po uputstvima ambulante.',
                        'Za račune osoblja, sigurnostnosne zapise, naplatu pretplate, javni imenik (nepreuzeti profili) i portal vlasnika (račun), :company je voditelj obrade. Granica uloga za portal i imenik čeka advokata. :pending',
                        'Kontakt za zaštitu podataka: :email.',
                    ],
                ],
                [
                    'h' => '2. Koje podatke obrađujemo',
                    'p' => [
                        'Tabela navodi kategorije, svrhu, pravni osnov i rok čuvanja. Osnovi i rokovi su predlog i čekaju advokata.',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Svrhe i pravni osnovi',
                    'p' => [
                        'Svrhe su pružanje usluge ambulante, prijava i sigurnostnost, podsjetnici za termine, naplata, javni imenik i, uz privolu, marketing. Pravni osnov po svrsi je naveden u tabeli. :pending',
                        'Kao pretpostavku za advokata navodimo novi Zakon o zaštiti ličnih podataka BiH ("Sl. glasnik BiH" 12/25), usklađen sa GDPR-om :verify. Nije potvrđeno ni da li zamjenjuje raniji zakon :pending',
                    ],
                ],
                [
                    'h' => '4. Podaci o zdravlju životinja i posebne kategorije',
                    'p' => [
                        'Klinički karton životinje (nalazi, terapija, vakcine, recepti) pripada ambulanti kao voditelju obrade; platforma ga obrađuje kao izvršitelj obrade i ne koristi za svoje svrhe ni za treniranje modela.',
                        'Podaci o zdravlju životinje nisu osobni podaci vlasnika, ali su sa njim povezani. Da li i kada se posebni režim za zdravstvene podatke primenjuje, utvrđuje advokat. :pending',
                        'Deljenje kartona između ambulanti događa se samo uz aktivnu privola vlasnika, sa rokom važenja, i vlasnik je može opozvati.',
                    ],
                ],
                [
                    'h' => '5. Primatelji i podizvršitelji obrade',
                    'p' => [
                        'Lista se generira iz servisa koji su u ovoj instalaciji uključeni i postavljeni.',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '6. Prenos van BiH',
                    'p' => [
                        'Pojedini podizvršitelji obrade rade van BiH i EGP (npr. u SAD). Mehanizam prenosa i uvjeti se utvrđuju uz advokata i prilažu ugovoru o obradi. :pending',
                    ],
                ],
                [
                    'h' => '7. Rokovi čuvanja',
                    'p' => [
                        'Rokovi su navedeni u tabeli iz odeljka 2. Rokovi za veterinarsku dokumentaciju i računovodstvene dokumente određuju se propisima i nisu potvrđeni u ovoj verziji. :pending',
                    ],
                ],
                [
                    'h' => '8. Vaša prava',
                    'p' => [
                        'Imate pravo na pristup, ispravku, brisanje, ograničenje, prenosivost i prigovor, kao i pravo da povučete privola.',
                        'Vlasnici mogu sami izvesti ili obrisati svoj račun na stranici /vlasnik/zahtev (link za potvrdu važi :link_hours h; brisanje se izvršava nakon :grace dana, do tada je moguće otkazivanje; karton i računi ostaju kod ambulante prema propisima :pending).',
                        'Ostale zahtjeve podnesite preko stranice Zahtjev za podatke ili na :email. Interni rok odgovora je :days dana :verify.',
                    ],
                ],
                [
                    'h' => '9. Veštačka inteligencija i automatizovano odlučivanje',
                    'p' => [
                        'AI nacrt bilješke je isključen zadano. Kada ga ambulanta uključi, tekst koji korisnik pošalje šalje se AI pružatelju navedenom u listi podizvršitelja obrade, a rezultat je samo nacrt koji potvrđuje veterinar. Platforma ne donosi automatizovane odluke sa pravnim dejstvom.',
                    ],
                ],
                [
                    'h' => '10. Maloljetna lica',
                    'p' => [
                        'Vlasnici su po pravilu punoletna lica. Uvjeti za maloljetne korisnike i privola roditelja se utvrđuju uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '11. Javni imenik i nepreuzeti profili',
                    'p' => [
                        'Imenik veterinarskih ustanova sadrži javno dostupne poslovne podatke. Za profile koje ustanova nije preuzela izvor podataka i pravni osnov (legitimni interes) čekaju advokata. :pending',
                        'Ispravka ili uklanjanje: svaki profil ima vezu "Prijavi grešku ili zatraži uklanjanje profila" (/imenik/{profil}/ispravka); zahtjev za uklanjanje odmah sakriva profil iz javnog imenika, a zahtjev pregleda administrator. Možete pisati i na :email. Rok za odgovor: :days dana :verify.',
                    ],
                ],
                [
                    'h' => '12. QR profil i izgubljeni ljubimac',
                    'p' => [
                        'Javna stranica ljubimca (QR) prikazuje samo najnužnije: ime, vrstu, rasu, boju, mikročip i kontakt vlasnika (ime, grad, telefon). Stranica se otvara tokenom, nije indeksirana i nije keširana. Prijava izgubljenog ljubimca je javna :lost_days dana. Kontrola vidljivosti telefona i rok tokena čekaju advokata. :pending',
                    ],
                ],
                [
                    'h' => '13. Kolačići',
                    'p' => [
                        'Koristimo samo neophodne i funkcionalne kolačiće; nema analitike ni marketinških kolačića. Detalji su u Politici kolačića.',
                    ],
                ],
                [
                    'h' => '14. Sigurnost',
                    'p' => [
                        'Primenjene mjere uključuju izolaciju podataka po ambulanti na nivou baze (RLS), drugi faktor za osoblje, zapisnik pristupa koji se ne može mijenjati i nečuvanje koordinata lokacije. Nijedna mjera ne garantuje potpunu sigurnost.',
                    ],
                ],
                [
                    'h' => '15. Pritužba nadzornom organu',
                    'p' => [
                        'Pritužbu možete podnijeti nadležnom nadzornom organu (Agencija za zaštitu ličnih podataka u BiH) :verify.',
                    ],
                ],
                [
                    'h' => '16. Izmjene i verzija',
                    'p' => [
                        'Važeća verzija dokumenta je :version. O bitnim izmjenama obavještavamo korisnike. :pending',
                    ],
                ],
            ],
        ],
        'cookies' => [
            'title' => 'Politika kolačića',
            'lead' => 'Koje kolačiće i slične tehnologije koristi Moj Veterinar. Nema analitike ni marketinga, zato nema ni banera za privola.',
            'sections' => [
                [
                    'h' => '1. Šta koristimo',
                    'p' => ['Tabela se generira iz postavka aplikacije (naziv i trajanje sesije).'],
                    'block' => 'cookies',
                ],
                [
                    'h' => '2. Analitika i marketing',
                    'p' => [
                        'Ne koristimo analitičke ni marketinške kolačiće i ne ugrađujemo alate trećih strana za praćenje. Zato je dovoljna ova informacija, bez banera za privola. Ako se to promjeni, dodaćemo baner i evidenciju privole prije uvođenja. :pending',
                    ],
                ],
                [
                    'h' => '3. Video sa zahtjevom klika',
                    'p' => [
                        'Video uputstvo se učitava tek nakon klika (youtube-nocookie.com). Tada pružalac vidjea može postaviti sopstvene kolačiće prema svojim pravilima.',
                    ],
                ],
                [
                    'h' => '4. Kako upravljati',
                    'p' => [
                        'Neophodne kolačiće nije moguće isključiti bez gubitka prijave. Lokalno skladište i keš aplikacije možete obrisati u postavkima preglednika.',
                    ],
                ],
            ],
        ],
        'dpa' => [
            'title' => 'Obrada podataka (izvršitelj obrade)',
            'lead' => 'Javno obavještenje o odnosu obrade: ambulanta je voditelj obrade, :company je izvršitelj obrade. Ovo nije potpisan ugovor; potpisani ugovor o obradi (DPA) traži se na :email. Radna verzija.',
            'sections' => [
                [
                    'h' => '1. Predmet, trajanje, priroda i svrha',
                    'p' => [
                        'Platforma obrađuje podatke ambulante o vlasnicima i životinjama radi vođenja evidencije, zakazivanja, naplate i komunikacije, u trajanju ugovora sa ambulantom. :pending',
                    ],
                ],
                [
                    'h' => '2. Vrste podataka i kategorije lica',
                    'p' => [
                        'Kategorije podataka i lica su navedene u tabeli (vlasnici, osoblje ambulante, životinje).',
                    ],
                    'block' => 'inventory',
                ],
                [
                    'h' => '3. Uputstva voditelja obrade',
                    'p' => [
                        'Izvršitelj obrade obrađuje podatke samo po dokumentovanim uputstvima ambulante i ne koristi ih za sopstvene svrhe niti za treniranje modela.',
                    ],
                ],
                [
                    'h' => '4. Povjerljivost',
                    'p' => ['Osoblje sa pristupom je obavezno na povjerljivost. :pending'],
                ],
                [
                    'h' => '5. Mjere sigurnosti',
                    'p' => [
                        'Izolacija podataka po ambulanti na nivou baze (RLS), uloge i dozvole, drugi faktor za osoblje, zapisnik pristupa koji se ne može mijenjati, antivirusna provjera otpremljenih dokumenata, ograničenje broja pokušaja prijave. Potpun opis mjera čeka advokata i tehnički pregled. :pending',
                    ],
                ],
                [
                    'h' => '6. Podizvršitelji obrade',
                    'p' => [
                        'Lista ispod se generira iz servisa koji su u ovoj instalaciji uključeni. O promjeni liste ambulante se obavještavaju i imaju pravo prigovora. :pending',
                    ],
                    'block' => 'processors',
                ],
                [
                    'h' => '7. Prenos van BiH',
                    'p' => [
                        'Uvjeti i mehanizam prenosa podataka podizvršiteljima obrade van BiH i EGP određuju se uz advokata. :pending',
                    ],
                ],
                [
                    'h' => '8. Pomoć voditelju obrade',
                    'p' => [
                        'Izvršitelj obrade pomaže ambulanti oko zahtjeva lica na koja se podaci odnose, procjene uticaja i povreda osobnih podataka. Vlasnik može sam izvesti ili obrisati podatke računa (/vlasnik/zahtev).',
                    ],
                ],
                [
                    'h' => '9. Povreda podataka',
                    'p' => [
                        'Izvršitelj obrade obavještava ambulantu o povredi podataka bez nepotrebnog odlaganja i u roku koji omogućava prijavu nadzornom organu u zakonskom roku (pretpostavka 72 h :verify). :pending',
                    ],
                ],
                [
                    'h' => '10. Revizija i inspekcija',
                    'p' => [
                        'Ambulanta može tražiti informacije potrebne za dokaz usklađenosti. Način revizije čeka advokata. :pending',
                    ],
                ],
                [
                    'h' => '11. Vraćanje i brisanje po prestanku',
                    'p' => [
                        'Po prestanku ugovora podaci se vraćaju ili brišu prema ugovoru; rokovi i zakonska zadržavanja čekaju advokata. :pending',
                    ],
                ],
                [
                    'h' => '12. Odgovornost i mjerodavno pravo',
                    'p' => ['Čeka advokata. :pending'],
                ],
            ],
        ],
        'imprint' => [
            'title' => 'Pravne informacije',
            'lead' => 'Podaci o izdavaocu platforme Moj Veterinar. Vrednosti dolaze iz postavka okruženja (LEGAL_COMPANY_*); neispunjena polja su označena sa [POPUNITI].',
            'sections' => [
                [
                    'h' => 'Izdavatelj',
                    'block' => 'company',
                ],
                [
                    'h' => 'Nadzorni organ za zaštitu podataka',
                    'p' => ['Agencija za zaštitu ličnih podataka u BiH :verify. :pending'],
                ],
            ],
        ],
        'request' => [
            'title' => 'Zahtjev za podatke',
            'lead' => 'Ostvarivanje prava: pristup, ispravka, brisanje, prigovor. Zahtjevi idu na kontakt za zaštitu podataka.',
            'sections' => [
                [
                    'h' => 'Brzi putevi',
                    'ul' => [
                        'Vlasnik životinje: izvoz ili brisanje računa na /vlasnik/zahtev (potvrda linkom iz e-pošte).',
                        'Imenik ustanova: ispravka ili uklanjanje profila preko veze "Prijavi grešku ili zatraži uklanjanje profila" na samom profilu.',
                        'Odjava marketinga: link za odjavu u svakoj poruci.',
                    ],
                ],
                [
                    'h' => 'Ostali zahtjevi',
                    'p' => [
                        'Ako se vaš zahtjev odnosi na karton u ambulanti, ambulanta je voditelj obrade i može vas uputiti da zahtjev podnesete njoj; mi ćemo ga proslediti kad je to potrebno. Interni rok odgovora: :days dana :verify.',
                    ],
                    'block' => 'request_form',
                ],
            ],
        ],
    ],
];
