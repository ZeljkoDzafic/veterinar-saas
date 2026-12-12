import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:qr_flutter/qr_flutter.dart';
import 'package:veterinarian_saas_mobile/api/portal_api.dart';
import 'package:veterinarian_saas_mobile/api/veterinarian_api.dart';
import 'package:veterinarian_saas_mobile/l10n/app_localizations.dart';
import 'package:veterinarian_saas_mobile/models/animal.dart';
import 'package:veterinarian_saas_mobile/models/directory_profile.dart';
import 'package:veterinarian_saas_mobile/models/owner_extras.dart';
import 'package:veterinarian_saas_mobile/screens/directory_bih_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/booking_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/favorites_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/login_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/lost_pets_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/pet_qr_screen.dart';
import 'package:veterinarian_saas_mobile/session/portal_session.dart';
import 'package:veterinarian_saas_mobile/theme/app_theme.dart';
import 'package:veterinarian_saas_mobile/widgets/banner_strip.dart';

import 'support/harness.dart';

void _big(WidgetTester t) {
  t.view.physicalSize = const Size(900, 2200);
  t.view.devicePixelRatio = 2;
  addTearDown(t.view.reset);
}

const Map<String, dynamic> _cat = <String, dynamic>{'id': 5, 'name': 'Maca', 'species': 'Mačka'};

void main() {
  group('models', () {
    test('Favorite parses practice and practitioner shapes', () {
      final Favorite p = Favorite.fromJson(<String, dynamic>{
        'id': 3, 'type': 'practice', 'practice': <String, dynamic>{'name': 'Vet A', 'slug': 'vet-a', 'city': 'Tuzla', 'phone': '1'}, 'practitioner': null,
      });
      expect(p.isPractitioner, isFalse);
      expect(p.practiceName, 'Vet A');
      final Favorite v = Favorite.fromJson(<String, dynamic>{'id': 4, 'type': 'practitioner', 'practitioner': <String, dynamic>{'id': 9, 'name': 'Dr X', 'title': 'dr. vet. med.'}});
      expect(v.isPractitioner, isTrue);
      expect(v.practitionerName, 'Dr X');
      expect(Favorite.fromJson(const <String, dynamic>{}).id, '');
    });

    test('LostPetReport, PetPublicProfile and PromoBanner are tolerant', () {
      final LostPetReport r = LostPetReport.fromJson(<String, dynamic>{'id': 1, 'status': 'active', 'animal': <String, dynamic>{'id': 5, 'name': 'Maca'}, 'show_animal_name': 1, 'last_seen_at': '2026-12-01T10:00:00Z'});
      expect(r.isActive, isTrue);
      expect(r.animalName, 'Maca');
      expect(r.showAnimalName, isTrue);
      expect(r.lastSeenAt, isNotNull);
      final PetPublicProfile off = PetPublicProfile.fromJson(<String, dynamic>{'enabled': false, 'url': null, 'qr_svg': null});
      expect(off.enabled, isFalse);
      expect(off.url, isNull);
      final PromoBanner b = PromoBanner.fromJson(<String, dynamic>{'id': 1, 'title': 'T', 'image_url': 'http://insecure/x.png', 'link_url': 'https://ok.test'});
      expect(b.imageUrl, isNull);
      expect(b.linkUrl, 'https://ok.test');
    });

    test('BookingSlot keeps the server string and skips invalid rows', () {
      final BookingSlot? s = BookingSlot.tryParse(<String, dynamic>{'starts_at': '2026-12-20T09:00:00+01:00', 'practitioner_id': 2, 'practitioner_name': 'Dr X'});
      expect(s!.startsAt, '2026-12-20T09:00:00+01:00');
      expect(s.practitionerId, '2');
      expect(BookingSlot.tryParse(<String, dynamic>{'starts_at': 'nonsense'}), isNull);
      expect(BookingSlot.tryParse(const <String, dynamic>{}), isNull);
    });

    test('DirectoryProfile needs slug and name', () {
      expect(DirectoryProfile.tryParse(<String, dynamic>{'slug': 'a'}), isNull);
      final DirectoryProfile? p = DirectoryProfile.tryParse(<String, dynamic>{'slug': 'a', 'name': 'A', 'has_emergency': true, 'working_hours': <String, dynamic>{'mon': '8-16'}});
      expect(p!.hasEmergency, isTrue);
      expect(p.workingHours, isNull);
    });
  });

  group('PortalApi', () {
    test('favorites: add by slug, add by practitioner id, remove', () async {
      final List<Map<String, dynamic>> bodies = <Map<String, dynamic>>[];
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/favorites': (http.Request r) {
          bodies.add(jsonDecode(r.body) as Map<String, dynamic>);
          return json(<String, dynamic>{'data': <String, dynamic>{'id': 1, 'type': 'practice'}}, 201);
        },
        'DELETE /api/portal/favorites/1': (_) => json(<String, dynamic>{'message': 'ok'}),
      });
      final PortalApi api = apiFor(s);
      await api.addFavorite(practiceSlug: 'vet-a');
      await api.addFavorite(practitionerId: '9');
      await api.removeFavorite('1');
      expect(bodies[0], <String, dynamic>{'practice': 'vet-a'});
      expect(bodies[1], <String, dynamic>{'practitioner_id': 9});
      expect(s.requests.last.method, 'DELETE');
    });

    test('reportLostPet sends no coordinates and omits empty fields', () async {
      late Map<String, dynamic> body;
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/lost-pets': (http.Request r) {
          body = jsonDecode(r.body) as Map<String, dynamic>;
          return json(<String, dynamic>{'data': <String, dynamic>{'id': 1, 'status': 'active'}}, 201);
        },
      });
      await apiFor(s).reportLostPet(animalId: '5', area: ' Centar ', description: '  ');
      expect(body, <String, dynamic>{'animal_id': 5, 'last_seen_area': 'Centar', 'show_animal_name': false});
      expect(body.keys.any((String k) => k.contains('lat') || k.contains('lng')), isFalse);
    });

    test('public profile: PUT enable, POST rotate, DELETE revoke', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'PUT /api/portal/animals/5/public-profile': (http.Request r) {
          expect(jsonDecode(r.body), <String, dynamic>{'show_name': true, 'show_microchip': false});
          return json(<String, dynamic>{'data': <String, dynamic>{'enabled': true, 'url': 'https://x.test/pet/abc'}});
        },
        'POST /api/portal/animals/5/public-profile/rotate': (_) => json(<String, dynamic>{'data': <String, dynamic>{'enabled': true, 'url': 'https://x.test/pet/def'}}),
        'DELETE /api/portal/animals/5/public-profile': (_) => json(<String, dynamic>{'data': <String, dynamic>{'enabled': false}}),
      });
      final PortalApi api = apiFor(s);
      expect((await api.enablePetProfile('5', showName: true)).url, endsWith('abc'));
      expect((await api.rotatePetProfile('5')).url, endsWith('def'));
      expect((await api.disablePetProfile('5')).enabled, isFalse);
    });

    test('booking: slots query and 409 surfaces the status', () async {
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/booking/slots': (http.Request r) {
          expect(r.url.queryParameters['service_id'], '3');
          expect(r.url.queryParameters['practitioner_id'], '2');
          expect(r.url.queryParameters['date_from'], '2026-12-20');
          return json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'starts_at': '2026-12-20T09:00:00+01:00'}], 'meta': <String, dynamic>{}});
        },
        'POST /api/portal/appointments': (_) => json(<String, dynamic>{'message': 'Termin je zauzet.'}, 409),
      });
      final PortalApi api = apiFor(s);
      expect((await api.getBookingSlots(serviceId: '3', from: DateTime(2026, 12, 20), practitionerId: '2')).length, 1);
      await expectLater(
        api.bookAppointment(animalId: '5', serviceId: '3', startsAt: '2026-12-20T09:00:00+01:00'),
        throwsA(isA<PortalApiException>().having((PortalApiException e) => e.statusCode, 'status', 409)),
      );
    });

    test('banners list parses', () async {
      final FakeServer s = FakeServer(<String, Handler>{'GET /api/portal/banners': (_) => json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'id': 1, 'title': 'Akcija'}]})});
      expect((await apiFor(s).getBanners()).single.title, 'Akcija');
    });
  });

  group('screens', () {
    testWidgets('favorites list, remove and 404 on add', (WidgetTester tester) async {
      _big(tester);
      bool removed = false;
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/favorites': (_) => json(<String, dynamic>{
              'data': removed
                  ? <dynamic>[]
                  : <dynamic>[
                      <String, dynamic>{'id': 1, 'type': 'practice', 'practice': <String, dynamic>{'name': 'Vet A', 'slug': 'vet-a', 'city': 'Tuzla'}},
                      <String, dynamic>{'id': 2, 'type': 'practitioner', 'practice': <String, dynamic>{'name': 'Vet A'}, 'practitioner': <String, dynamic>{'id': 9, 'name': 'Dr Haris'}},
                    ]
            }),
        'DELETE /api/portal/favorites/1': (_) {
          removed = true;
          return json(<String, dynamic>{'message': 'ok'});
        },
        'POST /api/portal/favorites': (_) => json(<String, dynamic>{'message': 'nema'}, 404),
      });
      await tester.pumpWidget(scoped(const FavoritesScreen(), server: s));
      await tester.pumpAndSettle();
      expect(find.text('Vet A'), findsWidgets);
      expect(find.text('Dr Haris'), findsOneWidget);
      await tester.tap(find.byTooltip('Ukloni iz favorita').first);
      await tester.pumpAndSettle();
      expect(find.text('Nema favorita'), findsOneWidget);

      await tester.tap(find.text('Dodaj ambulantu'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'nepoznata');
      await tester.tap(find.text('Sačuvaj'));
      await tester.pumpAndSettle();
      expect(find.text('Ambulanta ili veterinar nije pronađen.'), findsOneWidget);
    });

    testWidgets('lost pets: list active report and submit a new one', (WidgetTester tester) async {
      _big(tester);
      Map<String, dynamic>? sent;
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/lost-pets': (_) => json(<String, dynamic>{
              'data': <dynamic>[<String, dynamic>{'id': 1, 'status': 'active', 'animal': <String, dynamic>{'id': 5, 'name': 'Maca'}, 'last_seen_area': 'Centar'}]
            }),
        'GET /api/portal/animals': (_) => json(<String, dynamic>{'data': <dynamic>[_cat]}),
        'POST /api/portal/lost-pets': (http.Request r) {
          sent = jsonDecode(r.body) as Map<String, dynamic>;
          return json(<String, dynamic>{'data': <String, dynamic>{'id': 2, 'status': 'active'}}, 201);
        },
      });
      await tester.pumpWidget(scoped(const LostPetsScreen(), server: s));
      await tester.pumpAndSettle();
      expect(find.text('Maca'), findsOneWidget);
      expect(find.text('Aktivna'), findsOneWidget);
      expect(find.text('Pronađen je'), findsOneWidget);

      await tester.tap(find.text('Prijavi izgubljenog ljubimca'));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('lost-animal')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Maca').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Pošalji prijavu'));
      await tester.pumpAndSettle();
      expect(sent!['animal_id'], 5);
      expect(find.text('Prijava je poslana.'), findsOneWidget);
    });

    testWidgets('lost pet 409 shows the already-active message', (WidgetTester tester) async {
      _big(tester);
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/animals': (_) => json(<String, dynamic>{'data': <dynamic>[_cat]}),
        'POST /api/portal/lost-pets': (_) => json(<String, dynamic>{'message': 'x'}, 409),
      });
      await tester.pumpWidget(scoped(const LostPetReportForm(), server: s));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('lost-animal')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Maca').last);
      await tester.pumpAndSettle();
      await tester.tap(find.text('Pošalji prijavu'));
      await tester.pumpAndSettle();
      expect(find.text('Za ovog ljubimca već postoji aktivna prijava.'), findsOneWidget);
    });

    testWidgets('QR profile: off by default, enable shows the QR, revoke returns to off', (WidgetTester tester) async {
      _big(tester);
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/animals/5/public-profile': (_) => json(<String, dynamic>{'data': <String, dynamic>{'enabled': false, 'url': null}}),
        'PUT /api/portal/animals/5/public-profile': (_) => json(<String, dynamic>{'data': <String, dynamic>{'enabled': true, 'show_name': false, 'show_microchip': false, 'url': 'https://x.test/pet/abc'}}),
        'DELETE /api/portal/animals/5/public-profile': (_) => json(<String, dynamic>{'data': <String, dynamic>{'enabled': false}}),
      });
      await tester.pumpWidget(scoped(PetQrScreen(animal: Animal.fromJson(_cat)), server: s));
      await tester.pumpAndSettle();
      expect(find.text('QR profil je isključen'), findsOneWidget);
      expect(find.byType(QrImageView), findsNothing);
      await tester.tap(find.text('Uključi QR profil'));
      await tester.pumpAndSettle();
      expect(find.byType(QrImageView), findsOneWidget);
      expect(find.text('https://x.test/pet/abc'), findsOneWidget);
      await tester.tap(find.text('Opozovi QR profil'));
      await tester.pumpAndSettle();
      await tester.tap(find.widgetWithText(FilledButton, 'Opozovi QR profil'));
      await tester.pumpAndSettle();
      expect(find.text('QR profil je isključen'), findsOneWidget);
    });

    testWidgets('banner strip shows banners and hides itself on error', (WidgetTester tester) async {
      _big(tester);
      final FakeServer ok = FakeServer(<String, Handler>{'GET /api/portal/banners': (_) => json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'id': 1, 'title': 'Akcija vakcinacije', 'body': '-20%'}]})});
      await tester.pumpWidget(scoped(const BannerStrip(), server: ok));
      await tester.pumpAndSettle();
      expect(find.text('Akcija vakcinacije'), findsOneWidget);
      final FakeServer bad = FakeServer(<String, Handler>{'GET /api/portal/banners': (_) => json(<String, dynamic>{}, 500)});
      await tester.pumpWidget(scoped(const BannerStrip(), server: bad));
      await tester.pumpAndSettle();
      expect(find.text('Akcija vakcinacije'), findsNothing);
    });

    testWidgets('booking: pick pet and service, choose a slot, book', (WidgetTester tester) async {
      _big(tester);
      final String start = DateTime.now().add(const Duration(days: 2)).toUtc().toIso8601String();
      Map<String, dynamic>? sent;
      final FakeServer s = FakeServer(<String, Handler>{
        'GET /api/portal/animals': (_) => json(<String, dynamic>{'data': <dynamic>[_cat]}),
        'GET /api/portal/booking/services': (_) => json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'id': 3, 'name': 'Pregled', 'duration_minutes': 20, 'booking_mode': 'direct'}]}),
        'GET /api/portal/booking/practitioners': (_) => json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'id': 2, 'name': 'Dr Haris'}]}),
        'GET /api/portal/booking/slots': (_) => json(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'starts_at': start, 'practitioner_id': 2, 'practitioner_name': 'Dr Haris'}]}),
        'POST /api/portal/appointments': (http.Request r) {
          sent = jsonDecode(r.body) as Map<String, dynamic>;
          return json(<String, dynamic>{'data': <String, dynamic>{'id': 8, 'status': 'confirmed'}}, 201);
        },
      });
      await tester.pumpWidget(scoped(const BookingScreen(), server: s));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('booking-animal')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Maca').last);
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('booking-service')));
      await tester.pumpAndSettle();
      await tester.tap(find.textContaining('Pregled').last);
      await tester.pumpAndSettle();
      await tester.tap(find.byType(ActionChip).first);
      await tester.pumpAndSettle();
      expect(find.text('Termin se potvrđuje odmah.'), findsOneWidget);
      await tester.tap(find.text('Zakaži'));
      await tester.pumpAndSettle();
      expect(sent!['animal_id'], 5);
      expect(sent!['service_id'], 3);
      expect(sent!['starts_at'], start);
      expect(sent!['practitioner_id'], 2);
    });

    testWidgets('directory: lists profiles and applies the emergency filter', (WidgetTester tester) async {
      _big(tester);
      final List<Uri> urls = <Uri>[];
      final VeterinarianApi api = VeterinarianApi(
        baseUrl: testBase,
        client: MockClient((http.Request r) async {
          urls.add(r.url);
          return http.Response(
              jsonEncode(<String, dynamic>{
                'data': <dynamic>[<String, dynamic>{'slug': 'vet-a', 'name': 'Veterinarska stanica A', 'city': 'Tuzla', 'has_emergency': true, 'phone': '+38735000'}],
                'meta': <String, dynamic>{'current_page': 1, 'last_page': 1},
              }),
              200);
        }),
      );
      await tester.pumpWidget(MaterialApp(
        locale: const Locale('bs'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        theme: AppTheme.light(),
        home: DirectoryBihScreen(api: api),
      ));
      await tester.pumpAndSettle();
      expect(find.text('Veterinarska stanica A'), findsOneWidget);
      expect(urls.single.path, '/api/public/directory');
      await tester.tap(find.widgetWithText(FilterChip, 'Hitna pomoć'));
      await tester.pumpAndSettle();
      expect(urls.last.queryParameters['emergency'], '1');
    });

    testWidgets('login: 422 asks for the practice, picker fills the slug, then it is sent', (WidgetTester tester) async {
      _big(tester);
      String? practiceSent;
      final FakeServer s = FakeServer(<String, Handler>{
        'POST /api/portal/auth/otp/send': (http.Request r) {
          practiceSent = (jsonDecode(r.body) as Map<String, dynamic>)['practice'] as String?;
          return practiceSent == null || practiceSent!.isEmpty
              ? json(<String, dynamic>{'message': 'Navedite ambulantu.', 'errors': <String, dynamic>{'practice': <String>['x']}}, 422)
              : json(<String, dynamic>{'message': 'ok'});
        },
      });
      final PortalSession session = PortalSession(store: MemoryTokenStore(), client: s.client, baseUrl: testBase);
      final VeterinarianApi pub = VeterinarianApi(
        baseUrl: testBase,
        client: MockClient((http.Request r) async => http.Response(jsonEncode(<String, dynamic>{'data': <dynamic>[<String, dynamic>{'slug': 'vet-a', 'name': 'Vet A', 'city': 'Tuzla'}]}), 200)),
      );
      await tester.pumpWidget(MaterialApp(
        locale: const Locale('bs'),
        localizationsDelegates: AppLocalizations.localizationsDelegates,
        supportedLocales: AppLocalizations.supportedLocales,
        theme: AppTheme.light(),
        home: LoginScreen(session: session, practicesApi: pub),
      ));
      await tester.enterText(find.byType(TextField).first, '061111222');
      await tester.tap(find.text('Pošalji kod'));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('login-error')), findsOneWidget);
      expect(find.text('Šifra ordinacije (obavezno)'), findsOneWidget);

      await tester.tap(find.byKey(const Key('pick-practice')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Vet A'));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Pošalji kod'));
      await tester.pumpAndSettle();
      expect(practiceSent, 'vet-a');
      expect(find.textContaining('poveže kanal'), findsOneWidget);
    });
  });
}
