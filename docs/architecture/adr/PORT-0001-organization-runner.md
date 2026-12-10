# PORT-0001: Sistemski i javni tokovi rade kroz `OrganizationRunner`

Status: predloženo (preporuka za ljudski pregled, ne konačna odluka). Datum: 10. 12. 2026.

## Kontekst
Komande, javni tokovi bez prijave (brisanje naloga, odjava, API ključ) i cross-clinic čitanje nemaju HTTP tenant middleware. Tabele su pod FORCE RLS sa GUC-om `app.current_organization_id`, a `organizations` vidi samo tekuću ambulantu.

## Odluka
Jedna klasa, `App\Support\Privacy\OrganizationRunner`, postavlja GUC (`set_config(..., true)` u transakciji), vraća prethodnu vrijednost i nikad ne zaobilazi RLS. Lista ambulanti se čita preko `DB_MIGRATION_CONNECTION` (samo `id`). Servisi su napisani tako da ne zavise od načina razrješavanja tenanta.

## Posljedice
- Radi prije i poslije `feature/security-p0` (test `PortServicesUnderRlsTest` sa NOSUPERUSER rolom).
- Ako sigurnosna grana uvede svoj mehanizam za sistemske poslove, zamjena je na jednom mjestu.
- Petlja po ambulantama je O(broj ambulanti); prihvatljivo za pilot, preispitati kasnije.
- Nova zavisnost u composeru nije dodana.

Dopuna (faza 3): lista ambulanti i provjera aktivnosti sada idu kroz `SystemContext` (sistemska rola, samo `id`/status), ne preko `DB_MIGRATION_CONNECTION`; aplikacija ne treba vlasničku konekciju u runtime-u.
