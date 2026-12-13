# ADR-0023: Vlasnik uređuje svoj dio profila ljubimca (zasebna tabela umjesto prava upisa u `animals`)

- Status: **PRIJEDLOG** (implementirano u grani `feat/last-code`; ovo je preporuka za ljudski pregled, ne definitivan zaključak).
- Datum: 13. 12. 2026.
- Zadatak: TB-14 (spec 006)
- Povezano: ADR-0007 (RLS), ADR-0009 (nema koordinata), spec 006 (QR profil, izgubljeni ljubimci, `LostPetPhotoService`), samootkazivanje termina (`Portal\AppointmentController::cancel`).

## Kontekst
Vlasnik treba urediti profil svog ljubimca (ime, fotografija, napomene, kontakt preference). Vlasnik namjerno NEMA RLS pravo upisa u `animals`: red životinje je klinički zapis ambulante (mikročip, vrsta, rasa, datum rođenja, klinička napomena, upozorenja). RLS ne zna za kolone, pa bi svaka široka UPDATE politika dala vlasniku pravo da promijeni i mikročip ili datum rođenja.

## Razmatrane varijante
1. **Uska UPDATE politika na `animals`** za vlasnika. Odbačeno: RLS ograničava redove, ne kolone; dozvoljene kolone bi branio samo aplikativni kod (ili trigger), a baza bi i dalje dopuštala izmjenu mikročipa onome ko zaobiđe kontroler.
2. **Kontrolisan servis kroz `SystemContext`** (kao samootkazivanje termina: provjera vlasništva kroz vlasnički RLS, pa upis kao sistemska rola). Radi, ali upis zaobilazi RLS, pa sigurnost zavisi isključivo od ispravnosti kontrolera i spiska kolona; svaki budući bug je potencijalno cross-tenant ili izmjena kliničkog zapisa.
3. **Zasebna tabela `animal_owner_profiles`** sa vlasničkim RLS politikama (izabrano). Vlasnik piše samo u tu tabelu, a za `animals` i dalje nema nijednu politiku upisa.

## Odluka
1. **Tabela `animal_owner_profiles`** (jedan red po životinji, `UNIQUE(animal_id)`): `display_name` (80), `owner_notes` (1000 u API-ju), `contact_preferences` (jsonb: `channel` iz `any|phone|sms|viber|whatsapp|email`, `reminders` bool), `photo_path`. FORCE RLS; org-izolaciona politika kao kod ostalih tenant tabela.
2. **Vlasničke politike**: SELECT/INSERT/UPDATE samo za redove životinja koje vlasnik smije vidjeti (`app_current_owner_animal_ids()`), INSERT/UPDATE `WITH CHECK` traži `owner_id = app_current_owner_id()` i `organization_id = app_current_owner_org_id()`. Nema DELETE (profil se prazni, ne briše). Politika je vezana za životinju, ne za `owner_id`, pa saupravitelj (`owner_animal`) vidi isti profil; `owner_id` bilježi ko je zadnji sačuvao.
3. **Šta vlasnik smije**: nadimak, napomene vlasnika, kontakt preference, fotografija. **Šta NE smije**: ime u kartonu (`animals.name`), mikročip, broj pasoša, vrsta, rasa, pol, datum rođenja/smrti, težina, status, klinička napomena, upozorenja, sterilizacija, `owner_id`, `organization_id`. API vraća **422** ako klijent pošalje bilo koje od tih polja (nije tiho ignorisanje), a baza ionako ne dopušta upis u `animals`.
4. **"Ime"** je u profilu `display_name` (nadimak): prikazuje se vlasniku uz službeno ime, nikad ga ne zamjenjuje u kartonu, nalazima, računima ni na javnim stranicama. Time izmjena imena ne može pokvariti identifikaciju pacijenta.
5. **Fotografija**: privatni disk, ponovo kodirana u JPEG (EXIF/GPS se odbacuje, tip se određuje po sadržaju, limit bajtova i piksela, smanjenje na 1280 px), služi se samo vlasniku (`private, no-store`). Nije javna i ne ulazi u QR profil ni u izgubljene ljubimce. Dijeli `App\Support\Images\SafeJpeg`.
6. **Audit** `portal.pet_owner_profile_updated` (ID životinje i NAZIVI izmijenjenih polja, nikad sadržaj; bez izmjene nema događaja), `portal.pet_photo_set`, `portal.pet_photo_removed`.
7. **Površine**: API `GET|PUT /portal/animals/{id}/profile`, `GET|POST|DELETE /portal/animals/{id}/profile/photo`; web `/moj-portal/ljubimci/{id}` (obrazac "Moj profil ljubimca"). Lista i detalj životinje dobijaju `display_name` i `has_photo`.

## Posljedice i otvorena pitanja
- **Zahtjev za ispravku podataka ambulante** (mikročip, vrsta, rasa, datum rođenja) NIJE građen: vlasnik se upućuje da pozove ambulantu. Ako se želi tok "vlasnik predlaže, veterinar odobrava", to je novi zadatak (nova tabela zahtjeva, zadatak u Practice panelu, audit odluke). ODLUKA: treba li.
- **Kontakt preference se bilježe, ali ih podsjetnici/kaskada kanala još ne čitaju** (ADR-0019 bira kanal po vlasniku). Povezivanje je odvojen korak; do tada su preference informacija za osoblje.
- Osoblje ambulante (Practice panel) još ne prikazuje `owner_notes`/`display_name`; red je dostupan kroz org-izolacionu politiku, prikaz je UI posao.
- **Javni pregled veterinara po ID-u** (drugi dio TB-14) se NE radi: protivrječi odluci iz `FavoritesController` (direktorij ne izlaže ID-eve veterinara). To je ODLUKA proizvoda, ne kod.
- Flutter ekran nije dodan u ovoj iteraciji (vidi `tasks.md`).
