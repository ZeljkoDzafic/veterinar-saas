# Spec 008: zadaci

## Urađeno u kodu
- [x] C-01 `config/messaging.php`: redoslijed (`OTP_CHANNEL_ORDER`, `REMINDER_CHANNEL_ORDER`), zaseban flag po kanalu, sve zadano isključeno (SMS zadnji i opcioni)
- [x] C-02 `ChannelDispatcher` + `ChannelRegistry` + `MessageChannel`/`LinkableChannel`, `NullChannel` (fail-closed), `DeliveryResult`
- [x] C-03 Adapteri: Telegram Bot API, Viber Public Account API, WhatsApp Cloud API (šabloni), SMS (postojeći `SmsGateway`, Infobip opciono), e-pošta, push
- [x] C-04 Migracija `0100_01_01_000001`: veze, tokeni, postavke ambulante, ledger webhook-ova; FORCE RLS; `notifications.channel` proširen; inventar (`tenant-tables.php`, `ChildTableAndPolicyInventoryTest`, `SystemContextUsageTest`); `db/schema.sql`
- [x] C-05 `ChannelLinkService`: jednokratni token (hash), povezivanje, STOP, idempotencija
- [x] C-06 `ChannelConsent`: `owners.preferences.consent_channels` (+ meta), pravila za kod i podsjetnike
- [x] C-07 Webhook-ovi `/api/webhooks/channels/{kanal}`: potpis, replay, STOP, 404 kad nije podešen; stari SMS STOP povlači i `consent_channels.sms`
- [x] C-08 `OtpDeliveryChain` + `DeliverPortalOtp` (zamjena `SendOtpSms`), API i web prijava, generičan odgovor, audit bez broja, uputa na stranici prijave
- [x] C-09 `AppointmentReminderService` na istoj kaskadi (+ push), uz saglasnost, log po pokušaju
- [x] C-10 Filament: stranica "Kanali poruka" (samo org_admin, bez tajni) + akcija "Poveži kanal poruka" (link + QR) na kartonu vlasnika
- [x] C-11 Lang (sr, bs, hr, en, sr-Cyrl), testovi sa lažnim provajderima, ADR-0019, `docs/CHANNELS.md`, `.env.example`

## Ostaje: odluka (vlasnik proizvoda)
- [ ] D-01 Koji kanali se uključuju prvi i u kojim državama (Telegram je najjednostavniji; Viber/WhatsApp traže ugovor i odobrenje)
- [ ] D-02 Da li se uključuje kod e-poštom (`OTP_EMAIL_ENABLED`): rizik pogrešne/tuđe adrese upisane u kartonu
- [ ] D-03 Da li SMS ostaje uopšte (trošak, `SMS_ENABLED`) i ko je gateway
- [ ] D-04 Rok važenja linka za povezivanje (60 min) i da li QR štampati na recepciji
- [ ] D-05 Pravni tekst pristanka na povezivanje (ko je voditelj/obrađivač, retencija chat id-a) (veze i tokeni se brišu pri anonimizaciji vlasnika, `OwnerAnonymizer`)

## Ostaje: podešavanje (čovjek, nijedan ključ nije u repou)
- [ ] P-01 Telegram: bot preko BotFather, `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET`, `setWebhook` sa `secret_token`, `TELEGRAM_ENABLED=true`
- [ ] P-02 Viber: Business/Public Account nalog, `VIBER_AUTH_TOKEN`, `VIBER_BOT_URI`, `VIBER_SENDER_NAME`, `set_webhook`, `VIBER_ENABLED=true`
- [ ] P-03 WhatsApp: Meta Business verifikacija, broj, `WHATSAPP_ACCESS_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID`, `WHATSAPP_BUSINESS_NUMBER`, `WHATSAPP_APP_SECRET`, `WHATSAPP_VERIFY_TOKEN`, odobreni šabloni `WHATSAPP_TEMPLATE_OTP` i `WHATSAPP_TEMPLATE_REMINDER`, webhook u Meta konzoli, `WHATSAPP_ENABLED=true`
- [ ] P-04 SMS (opciono): `SMS_DRIVER=infobip`, `INFOBIP_*`, `SMS_ENABLED=true`
- [ ] P-05 Isprazniti red poslova `SendOtpSms` pri deployu (ime reda promijenjeno)
- [ ] P-06 Napraviti i probati sve adaptere na stvarnom nalogu (staging) prije produkcije

## Ostaje: treća strana
- [ ] T-01 Telegram: uslovi korištenja botova; (nije potrebno odobrenje)
- [ ] T-02 Viber: ugovor/odobrenje Viber Business za poruke van konverzacije i cjenovnik
- [ ] T-03 Meta: verifikacija biznisa, odobrenje šablona (kategorija "authentication"/"utility"), cjenovnik po razgovoru
- [ ] T-04 DPA sa svakim provajderom; SMS operater: registracija alfanumeričkog pošiljaoca

## Ostaje: kod (nije urađeno u ovoj grani)
- [x] C-12 (faza 8: `OwnerChannelSelfService`, `ChannelsController`, web `/moj-portal/kanali`, `tests/Feature/PortalWeb/OwnerWebChannelsShareTest.php`) Vlasnik sam povezuje/odvezuje kanal iz portala (API `/portal/channels`, web "Moji kanali"; traži owner RLS politike i OpenAPI u obje kopije)
- [ ] C-13 Ponovni pokušaj `viber`/`whatsapp` adaptera sa backoff-om i praćenje isporuke (delivery receipts) kao u `termini-saas`
- [x] C-14 (faza 8: svrhe `confirmation` i `waitlist`, `AppointmentConfirmationService`, `WaitlistService`, `tests/Feature/Messaging/ConfirmationAndWaitlistCascadeTest.php`) Isporuka drugih poruka (potvrda termina, lista čekanja) istom kaskadom
- [ ] C-15 Ljudska provjera prevoda bs/hr/sr-Cyrl za `messaging.php`
