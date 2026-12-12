# Spec 008: Kaskada kanala za jednokratni kod i podsjetnike

Status: implementirano u grani `feat/otp-channel-cascade` (čeka pregled). Sav izlaz i pravila su preporuka za ljudski pregled, ne definitivan zaključak. Odluke su u ADR-0019; nadograđuje ADR-0016 i ADR-0018.

## Zahtjev
SMS kao provajder mora biti **opcioni**. Redoslijed kanala za dostavu jednokratnog koda (OTP) vlasnicima i za podsjetnike termina: **Telegram, Viber, WhatsApp, pa SMS** (SMS zadnji i neobavezan). E-pošta je dodatni opcioni kanal na kraju lanca (za kod: samo ako je uključena; za podsjetnike: servisna poruka). Push je dio lanca podsjetnika.

## Korisnici
1. **Vlasnik**: prijavljuje se kodom koji stiže tamo gdje je povezao ambulantu; može STOP-om odjaviti kanal.
2. **Prijem ambulante**: vlasniku koji nema povezan kanal daje jednokratan link/QR za povezivanje.
3. **Admin ambulante**: za svoju ambulantu može isključiti kanal koji je platforma uključila (bez pristupa tajnama).
4. **Platforma/DevOps**: uključuje kanale (flag + ključevi iz okruženja), postavlja webhook-ove.

## Scenariji
- S1 Vlasnik ima povezan Telegram: kod ide samo na Telegram. Ako Telegram padne, ide na Viber, pa WhatsApp, pa SMS (ako je uključen), pa e-poštu (ako je uključena).
- S2 Nijedan kanal nije dostupan: odgovor na "pošalji kod" je isti kao za nepoznat broj; audit `portal.otp_undeliverable` (id vlasnika, bez broja); stranica prijave uvijek upućuje da se link/QR traži u ambulanti.
- S3 Prijem: u kartonu vlasnika "Poveži kanal poruka", izbor kanala, link + QR (prikazuje se jednom, važi 60 min, jednokratan). Vlasnik otvori link, bot potvrdi povezivanje; saglasnost `consent_channels.<kanal> = true`.
- S4 Vlasnik pošalje STOP (ili blokira bota / odjavi se u Viberu): veza prestaje, saglasnost `false`, kod i podsjetnici više ne idu tim kanalom; odgovor na STOP je isti za poznatog i nepoznatog pošiljaoca.
- S5 `SMS_ENABLED=false` (zadano): SMS se nikad ne šalje, bez obzira na gateway. Uključen bez gatewaya: i dalje ništa (fail-closed).
- S6 Podsjetnik termina ide istom kaskadom (+ push), samo uz saglasnost (Telegram/Viber/WhatsApp/SMS/push traže izričit `true`; e-pošta je dopuštena osim ako je odbijena); svaki pokušaj se bilježi u `notifications` (kanal, uspjeh/neuspjeh).
- S7 Webhook: pogrešan potpis 401, nepodešen kanal 404, ponovljen događaj se obrađuje jednom, zakasnio LINK se odbacuje, STOP se uvijek poštuje.

## Pravila autorizacije
- Povezivanje izdaje osoblje ambulante za vlasnika svoje ambulante (RLS po `organization_id`; akcija traži pravo uređivanja vlasnika). Dovršava ga samo webhook sa provjerenim potpisom i važećim jednokratnim tokenom, u sistemskom opsegu (poznaje samo token/chat id).
- Platforma uključuje kanale; ambulanta ih može samo isključiti (`organization_channel_settings`), stranica "Kanali poruka" je samo za `org_admin`.
- Kod za prijavu blokira samo izričito povlačenje saglasnosti; podsjetnici traže izričit pristanak (osim e-pošte).

## Model podataka (migracija `0100_01_01_000001`)
`owner_channel_links` (chat id šifrovan, `external_hash` HMAC, status active/stopped), `owner_channel_link_tokens` (SHA-256 tokena, istek, `used_at`), `organization_channel_settings` (bez tajni), `channel_webhook_events` (platformska, samo sistemska uloga). Sve FORCE RLS; prve tri po `organization_id`. `notifications.channel` proširen sa `telegram`, `viber`. Saglasnost: `owners.preferences.consent_channels` + `consent_channels_meta`. Konfiguracija: `config/messaging.php`.

## Audit događaji
`portal.otp_sent` (kanal, id vlasnika), `portal.otp_undeliverable`, `portal.otp_delivery_failed` (ključevi kanala), `owner.channel_link_issued`, `owner.channel_linked`, `owner.channel_stopped` (razlog), `organization.channel_setting_changed`. Nikad broj telefona, kod, token, chat id ni tekst poruke.

## Rute
Webhook: `GET|POST /api/webhooks/channels/{telegram|viber|whatsapp}` (izuzeto iz OpenAPI kao ostali webhook-ovi: oblik tijela diktira treća strana). Filament: Practice stranica "Kanali poruka" (`/practice/kanali-poruka`), akcija "Poveži kanal poruka" na kartonu vlasnika. Nema novih JSON ruta, pa `openapi.yaml` (obje kopije) nije mijenjan.

## Acceptance (testovi, `tests/Feature/Messaging/*`, `tests/Feature/Filament/MessagingChannelsAdminTest.php`)
Redoslijed i konfigurabilnost, preskakanje isključenih/nedostupnih, fallback, nijedan kanal, svi pali (ponovni pokušaj), isključenje po ambulanti, izričito povlačenje, saglasnost za podsjetnike, SMS isključen ne šalje (ni sa gatewayem), SMS zadnji kad je uključen, e-pošta samo uz flag, odgovor ne otkriva postojanje broja i audit bez broja, chat id šifrovan i van audita, potpis/replay/STOP/blokiranje za Telegram, Viber i WhatsApp, jednokratnost i istek tokena, token drugog kanala ne vrijedi, RLS izolacija (kao uloga aplikacije) i putevi u sistemskom opsegu, podsjetnik kroz Telegram sa fallbackom i blokadom bota, lang paritet i neutralan tekst, Filament bez tajni, link/QR samo hash u bazi.

## Izvan opsega / otvoreno
Vidi `tasks.md` (odluke, podešavanje, treća strana) i `docs/CHANNELS.md`.
