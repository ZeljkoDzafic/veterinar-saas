# Kanali poruka: šta mora uraditi čovjek

Ovo je preporuka za ljudski pregled, ne definitivan zaključak. Vrijedi za spec 008 / ADR-0019. U repou nema nijednog ključa; svi kanali su zadano isključeni, a kanal bez svih ključeva nikad ne šalje (fail-closed). Poruke su neutralne (bez kliničkog sadržaja), a svaki adapter je testiran samo sa lažnim HTTP odgovorima: **isprobajte svaki na stvarnom nalogu u stagingu** prije produkcije.

Redoslijed (konfigurabilan): `OTP_CHANNEL_ORDER=telegram,viber,whatsapp,sms,mail`, `REMINDER_CHANNEL_ORDER=telegram,viber,whatsapp,sms,mail,push`. Bez uključenog kanala prijava kodom ne radi ni za koga.

## Zajedničko
- Webhook adresa za sve: `https://<domena>/api/webhooks/channels/<telegram|viber|whatsapp>`.
- Nakon promjene `.env`: `php artisan config:clear` (ili ponovo keširati) i restart Horizona.
- Povezivanje vlasnika: u kartonu vlasnika "Poveži kanal poruka", izabrati kanal, vlasniku pokazati/skenirati QR ili poslati link; važi 60 min i jednom. "Kanali poruka" (Practice panel) dozvoljava ambulanti da isključi kanal.
- Pravno (odluka, nije u kodu): tekst pristanka na povezivanje, DPA sa svakim provajderom, retencija chat id-a (veze se brišu pri anonimizaciji vlasnika).

## Telegram (najjednostavnije; bez odobrenja)
1. U Telegramu otvoriti @BotFather, `/newbot`, dobiti **bot token**; zapamtiti korisničko ime bota (bez @).
2. Izmisliti nasumičan `TELEGRAM_WEBHOOK_SECRET` (1-256 znakova `A-Za-z0-9_-`).
3. `.env`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, `TELEGRAM_ENABLED=true`.
4. Registrovati webhook: `POST https://api.telegram.org/bot<token>/setWebhook` sa `url=https://<domena>/api/webhooks/channels/telegram` i `secret_token=<TELEGRAM_WEBHOOK_SECRET>`. (Token ne stavljati u shell historiju koja se dijeli.)
5. Isprobati: izdati link u kartonu testnog vlasnika, otvoriti ga u Telegramu, očekivati poruku o povezivanju; poslati `STOP`.

## Viber (Business / Public Account)
1. Napraviti Viber Public Account / bot (Viber Admin Panel), dobiti **auth token**; zabilježiti URI naloga i neutralno ime pošiljaoca.
2. Za slanje poruka van aktivne konverzacije potreban je ugovor/odobrenje Viber Business (komercijalna stvar, nije provjereno ovdje).
3. `.env`: `VIBER_AUTH_TOKEN`, `VIBER_BOT_URI`, `VIBER_SENDER_NAME`, `VIBER_ENABLED=true`.
4. Registrovati webhook (`set_webhook`, `https://chatapi.viber.com/pa/set_webhook`) na `https://<domena>/api/webhooks/channels/viber`, događaji `conversation_started`, `unsubscribed`, `message`.
5. Povezivanje ide preko `viber://pa?chatURI=<URI>&context=<token>` (događaj `conversation_started`).

## WhatsApp (Cloud API)
1. Meta Business verifikacija, WhatsApp Business nalog i broj telefona (nije moguće preskočiti).
2. U Meta aplikaciji: **access token** (trajni, sistemski korisnik), **phone number id**, **app secret**, izmisliti **verify token**.
3. Napraviti i dati na odobrenje dva šablona (jezik `WHATSAPP_TEMPLATE_LANGUAGE`, zadano `hr`): `otp` (jedna varijabla `{{1}}` = kod; kategorija "authentication" ili "utility"; ako je authentication sa dugmetom za kopiranje koda, `WHATSAPP_OTP_CODE_BUTTON=true`, inače `false`; oblik nije potvrđen ovdje) i `reminder` (tri varijable: ljubimac, ambulanta, termin). Uz ta dva (C-14) postoje još dvije svrhe koje idu istom kaskadom: `confirmation` (potvrda termina, tri varijable: ljubimac, ambulanta, termin; `WHATSAPP_TEMPLATE_CONFIRMATION`) i `waitlist` (ponuda oslobođenog termina sa liste čekanja, četiri varijable: ljubimac, ambulanta, termin, sati; `WHATSAPP_TEMPLATE_WAITLIST`); redoslijed je `CONFIRMATION_CHANNEL_ORDER` / `WAITLIST_CHANNEL_ORDER`, push je samo za podsjetnike, a pristanak je isti kao za podsjetnik (e-pošta dozvoljena osim ako odbijena, ostali kanali tek uz izričit pristanak). Šabloni imaju jedan jezik: za više jezika potrebni su zasebni šabloni (nije izgrađeno).
4. `.env`: `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_BUSINESS_NUMBER` (cifre, za wa.me link), `WHATSAPP_APP_SECRET`, `WHATSAPP_VERIFY_TOKEN`, `WHATSAPP_TEMPLATE_OTP`, `WHATSAPP_TEMPLATE_REMINDER`, `WHATSAPP_ENABLED=true`.
5. U Meta konzoli webhook `https://<domena>/api/webhooks/channels/whatsapp` + verify token, pretplata na `messages`. Povezivanje: vlasnik otvori `wa.me/<broj>?text=<token>` i pošalje poruku.
6. Bez odobrenog šablona za svrhu (`otp`/`reminder`/`confirmation`/`waitlist`) kanal se za tu svrhu preskače.
7. (C-12) Vlasnik sam povezuje i prekida kanal iz portala: web `/moj-portal/kanali` i API `GET /portal/channels`, `POST /portal/channels/{kanal}/link`, `DELETE /portal/channels/{kanal}`. Link je isti jednokratan token kao na prijemu; saglasnost se bilježi tek kad provjereni webhook provajdera završi povezivanje, a prekid povlači saglasnost.

## SMS (opciono, zadnji)
1. Odluka: treba li uopšte (trošak). Bez njega proizvod radi.
2. Ugovor sa gatewayem (trenutno adapter za Infobip, NEPOTVRĐEN oblik zahtjeva), registracija alfanumeričkog pošiljaoca kod operatera.
3. `.env`: `SMS_DRIVER=infobip`, `INFOBIP_BASE_URL`, `INFOBIP_API_KEY`, `INFOBIP_SENDER`, **`SMS_ENABLED=true`** (bez ovog flaga se ne šalje ni uz gateway). Dolazni STOP: `SMS_WEBHOOK_SECRET` i `/api/webhooks/messaging/sms`.

## E-pošta (opciono)
- Kod: `OTP_EMAIL_ENABLED=true` (zadano isključeno; šalje na adresu koju je ambulanta upisala vlasniku, rizik pogrešne adrese). Podsjetnici: `REMINDER_EMAIL_ENABLED` (zadano uključeno). Zahtijeva podešen `MAIL_*`.

## Push
- Samo podsjetnici; traži `PUSH_ENABLED` i FCM podešavanje (`config/push.php`), uz `REMINDER_PUSH_ENABLED`.

## Provjera nakon uključivanja
`php artisan test --filter=Messaging`; ručno: povezati testnog vlasnika, tražiti kod na `/moj-portal/prijava`, provjeriti da stiže na prvi kanal, onemogućiti ga (flag) i provjeriti fallback; poslati STOP i provjeriti da kod više ne stiže tamo.
