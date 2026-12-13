# ADR-0017: AI nacrt kliničke bilješke iz diktata (iza flaga)

- Status: **PRIJEDLOG** (preporuka za ljudski pregled, ne definitivna odluka). Kod je iza flaga i isključen po defaultu; uključenje zahtijeva odluku vlasnika proizvoda, potpisan DPA i unos u DPIA.
- Datum: 11. 12. 2026.
- Zadatak: TB-01..TB-03, tender P0-6 (`TENDER-VETERINAR-ANALIZA-2026-12.md`)
- Povezano: Ustav §1, §4, §7; AGENTS pravila 1, 7, 11; port obrasca iz dental-saas ADR-0021
- Spec: `.specify/specs/006-tender-ai-portal-booking/spec.md`

## Kontekst
Tender traži AI modul, a Ustav §1 zabranjuje da AI izlaz bude dijagnoza ili terapijska odluka; §7 zabranjuje trening na zdravstvenim podacima; pravilo 7 zabranjuje sadržaj u logovima. Do sada AI u sistemu postoji samo kao deterministički triage i informativna lista. Nacrt bilješke prvi put šalje klinički tekst trećoj strani (subprocessor).

## Odluka
Ako vlasnik proizvoda odluči uključiti funkciju, ona radi ovako (`app/Domain/Clinical/Ai/*`, `app/Support/Privacy/PiiRedactor`, `AI_NOTE_DRAFT_ENABLED`, `ANTHROPIC_API_KEY`):
1. **Samo preuređivanje.** Model dobija tekst koji je veterinar izdiktirao/ukucao i vraća uredan tekst (pravopis, grupisanje). Prompt zabranjuje dopisivanje činjenica, dijagnozu, preporuku terapije, nove lijekove/doze i prognozu; nejasno se označava `[nejasno]`.
2. **Izlazni čuvar** (`OutputGuard`): odbija izlaz sa dijagnostičkim/terapijskim izrazom kojeg nije bilo u ulazu i svaki BROJ kojeg nije bilo u ulazu (izmišljene vrijednosti u veterinarskom kartonu su klinički rizik). Odbijanje se audituje (`ai.note_draft.rejected`).
3. **Samo NACRT.** `NoteDraft` nije klinički zapis; servis nema put upisa u kartonske tabele. `accept()` vraća tekst koji je čovjek pregledao i bilježi potvrdu; tekst u karton ulazi tek kad ga veterinar sam snimi, a potpis ide postojećim tokom (Ustav §4). Cilj umetanja su polja S, O, P, nikad procjena (A).
4. **Minimizacija.** `PiiRedactor` uklanja e-mail, telefon, duge šifre (JMBG, 15-cifreni mikročip) i imena koja pozivalac preda (vlasnik). Nema garancije za svako ime u slobodnom tekstu; UI upozorava da se ne unose identifikatori.
5. **Bez sadržaja u tragovima.** Audit nosi provajder, model, verziju prompta, dužine, broj redakcija, `edited`. Poruke grešaka nose samo HTTP status.
6. **Bez ključa isključeno** (`NullAiGateway`, nikad mrežni poziv); provajder je iza interfejsa `AiGateway`, zamjena ne dira domen. Lokalni model ostaje opcija iza istog interfejsa.
7. **Preduslovi prije uključenja (nisu u kodu):** zadaci O-1..O-5 u spec-u 006 (DPA/zero-retention, regija i pravni pregled prenosa, DPIA, trošak u ponudi, klinički pregled prompta i evaluacija po jezicima).

## Posljedice
- Dobijamo: ispunjen dio tenderskog AI zahtjeva bez narušavanja Ustava; sve iza flaga i interfejsa.
- Plaćamo: nova obrada zdravstvenih podataka kod treće strane; zaštite (redakcija imena, izlazni čuvar) su heuristike, ne dokaz; ljudska potvrda je jedina stvarna kontrola.
- NIJE pokriveno: asistencija dijagnostici, analiza kliničkih podataka, protokoli (tender 2.11). To traži odobren klinički sadržaj i zaseban ADR.

## Razmatrane alternative
- Automatski upis bez potvrde: odbačeno (Ustav §1, §4).
- Upis potvrđenog nacrta direktno u `clinical_records`: odbačeno u ovoj iteraciji; forma ostaje jedini put upisa, pa nema drugog puta koji zaobilazi verzioniranje.
- Ne raditi ništa: ostaje opcija ako DPA/regija ne prođu pravni pregled; kod je tada neaktivan interfejs.

## Dopuna E-04 (13. 12. 2026., grana `feat/d01-e02-e04-e05`)
Provjera "nikad dijagnoza" je dopunjena (preporuka za ljudski pregled, ne dokaz):
1. **Regresija izlaznog čuvara** na veterinarski kontekst sr/bs/hr/en: `tests/Unit/Ai/OutputGuardVeterinaryRegressionTest.php` (dijagnoza, diferencijalna, sumnja, procjena, prognoza, prepisujem/propisujem/ordiniram, recept, preporuka, terapija, liječenje/lečenje, tretman, antibiotik, doza/doziranje, `mg/kg`, `ml`, izmišljeni brojevi, en: diagnosis, suspected, consistent with, I prescribe, should, dose, assessment). Uzorak `OutputGuard` je proširen; riječ koju je veterinar sam izdiktirao i dalje prolazi.
2. **Audit bez teksta**: bilježe se i `ai.note_draft.rate_limited`, `ai.note_draft.failed` i `ai.note_draft.practice_switch` (samo razlog, dužine, model, verzija prompta); test `NoteDraftLimitsAndSwitchTest`.
3. **Ograničenja po ambulanti**: minutni limit po korisniku i po ambulanti (`AI_NOTE_DRAFT_USER_PER_MINUTE`=6, `AI_NOTE_DRAFT_PRACTICE_PER_MINUTE`=20), dnevni limit po ambulanti (`AI_NOTE_DRAFT_DAILY_LIMIT`=100; vrijednosti su ZADANE mehanike, ne preporuka) i trajni brojač `ai_usage_daily` (zahtjevi, generisano, odbijeno, greške, znakovi, tokeni od provajdera ili procjena znakovi/4; bez teksta, životinje, vlasnika i korisnika). Novac se računa samo ako je upisana cijena po milion tokena (`AI_NOTE_DRAFT_COST_PER_MILLION_TOKENS`, zadano `null`, odluka O-4).
4. **Prekidač po ambulanti**: funkcija je dostupna ambulanti tek kad je (a) uključena na platformi (zastavica + ključ), (b) u planu (entitlement `ai_note_draft`, ADR-0020) i (c) ambulanta je IZRIČITO uključila (`organizations.settings.ai.note_draft`, stranica "Plan i potrošnja", audit). Bez ambulante (null) je uvijek isključeno. Ovo je promjena u odnosu na prvu verziju: ranije je radilo za sve ambulante čim je platforma uključena.
5. Odluke O-1..O-6 ostaju otvorene i nepromijenjene (DPA, regija, DPIA, trošak, klinički pregled prompta, obim): vidi `.specify/specs/006-tender-ai-portal-booking/tasks.md`.
