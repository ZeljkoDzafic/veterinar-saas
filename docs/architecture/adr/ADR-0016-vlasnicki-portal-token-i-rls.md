# ADR-0016: Vlasnički portal — token pripada vlasniku, owner-scoped RLS, bez organizacijskog konteksta

- Status: **PRIJEDLOG** (implementirano u grani `feature/phase3`; čeka pregled; ovo je preporuka za ljudski pregled, ne definitivan zaključak)
- Datum: 10. 12. 2026.
- Zadatak: A-10, A-15 (N4)
- Povezano: ADR-0007 (RLS), `docs/AUDIT-2026-12.md` N4, migracija `0031`

## Kontekst
Portal (`/api/portal/*`) nije mogao raditi: guard `portal` je imao provider `owners`, a token se izdavao korisniku (`users`); kontroleri su zvali `$request->user('portal')->owner` koji ne postoji; pod aktivnim RLS-om portal nije imao nikakav kontekst. Vlasnik u ovom sistemu je red u `owners` PO ambulanti (`owners.organization_id`), nije globalni identitet.

## Odluka
1. **Token pripada redu `owners`** (`tokenable_type = App\Models\Owner`), sa abilityjima `portal`, `org:<id>` i `owner:<id>`. Guard `portal` (provider `owners`) prihvata samo takav token; token osoblja se odbija sa 401. Sanctum `guard => []` isključuje sesijsku autentifikaciju.
2. Middleware `portal.owner` pri SVAKOM zahtjevu provjerava ability-je, da je vlasnik aktivan, neanonimiziran i neobrisan, i tek tada postavlja `app.current_owner_id`. Organizacijski kontekst (`app.current_organization_id`) je `0`: u portalu se ništa ne vidi organizacijski.
3. Migracija `0031`: funkcije `app_current_owner_id()`, `app_current_owner_org_id()`, `app_current_owner_animal_ids()` i aditivne politike: SELECT samo vlastitih redova (vlasnik, životinje, potpisani zapisi, posjete, saglasnosti, sertifikati...), UPDATE/INSERT samo vlastitih `consents` i `marketing_consents` u vlastitoj ambulanti, INSERT audit reda. Nijedna politika ne daje UPDATE nad `owners`.
4. Pristup vlastitim podacima **ne zavisi od reda u `consents`**. Prije je portal tražio saglasnost vlasnika da vidi vlastiti karton, što je bez smisla i miješalo se sa saglasnostima za druge ambulante. `consents` sada znači isključivo "šta DRUGE ambulante smiju čitati".
5. Dijeljenje kartona i marketing idu kroz portal (`ConsentSharingService`, `MarketingConsentService`), uz verziju teksta za marketing i obavezan istek za dijeljenje.

## Posljedice i otvorena pitanja za čovjeka
- **Jedan token = jedan vlasnički zapis = jedna ambulanta.** Isti telefon u više ambulanti daje više redova; OTP prima opcioni `practice` (slug), inače se bira najstariji zapis. Jedinstven vlasnički identitet kroz ambulante (arhitektura iz AGENTS.md: "vlasnik ima jedan globalni identitet") traži šemu koja ne postoji i novi ADR.
- OTP prijava je sada dozvoljena svakom aktivnom vlasniku sa telefonom (ranije se tražio `owners.user_id`, koji nijedan tok ne postavlja). Troškovi SMS-a su ograničeni throttleom (5/min po IP, 3 po telefonu u 10 min); preporučiti dodatnu kontrolu prije produkcije.
- Zakazivanje za POSTOJEĆE klijente kroz portal nije izgrađeno (anonimni tok uvijek pravi novu, nepotvrđenu evidenciju, A-11); to traži organizacijski kontekst samo za provjeru dostupnosti.
- Pravna ocjena (GDPR/ZZPL pristup vlastitim podacima, retencija) je NEPOTVRĐENA.

## Dopuna: zaštite iza zastavice (grana `feat/remaining-code-tasks`)
Preporučena varijanta iz ovog ADR-a implementirana je uz konfiguraciju (`config/portal.php`), zadano isključena tamo gdje mijenja ponašanje:
- `PORTAL_OTP_REQUIRE_PRACTICE` (zadano `false`): kad je `true`, `practice` (slug) je obavezan pri slanju i provjeri koda; nema nagađanja "najstariji zapis". Preporuka za ljudski pregled: uključiti u produkciji čim mobilni klijent doda izbor ambulante.
- `PORTAL_OTP_DAILY_LIMIT` (zadano 10 kodova po telefonu na 24 h, 0 = isključeno): kontrola troška SMS-a uz postojeći throttle.

Ostaje ODLUKA: jedinstven vlasnički identitet kroz ambulante (nova šema + novi ADR) i pravna ocjena pristupa vlastitim podacima.
