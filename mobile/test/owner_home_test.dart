import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/l10n/app_localizations.dart';
import 'package:veterinarian_saas_mobile/push/push_registration.dart';
import 'package:veterinarian_saas_mobile/screens/portal_screen.dart';
import 'package:veterinarian_saas_mobile/session/portal_session.dart';
import 'package:veterinarian_saas_mobile/theme/app_theme.dart';

import 'support/harness.dart';

Map<String, dynamic> _list(List<Map<String, dynamic>> rows) => <String, dynamic>{'data': rows};

FakeServer _server({List<Map<String, dynamic>> animals = const <Map<String, dynamic>>[], List<Map<String, dynamic>> farms = const <Map<String, dynamic>>[]}) {
  return FakeServer(<String, Handler>{
    'GET /api/portal/animals': (_) => json(_list(animals)),
    'GET /api/portal/farms': (_) => json(_list(farms)),
    'GET /api/portal/withdrawals': (_) => json(<String, dynamic>{'data': <dynamic>[], 'disclaimer': 'x'}),
    'GET /api/portal/notifications': (_) => json(_list(<Map<String, dynamic>>[
          <String, dynamic>{'id': 'n1', 'title': 'Nalaz je spreman', 'data': <String, dynamic>{'sample_id': 1}, 'read_at': null},
          <String, dynamic>{'id': 'n2', 'title': 'Staro', 'data': <String, dynamic>{}, 'read_at': '2026-12-01T00:00:00Z'},
        ])),
  });
}

Future<void> _pumpPortal(WidgetTester tester, FakeServer server, {PortalSession? session}) async {
  tester.view.physicalSize = const Size(900, 1800);
  tester.view.devicePixelRatio = 2;
  addTearDown(tester.view.reset);
  final PortalSession s = session ?? PortalSession(store: MemoryTokenStore('tok'), client: server.client, baseUrl: testBase);
  await s.restore();
  await tester.pumpWidget(MaterialApp(
    locale: const Locale('bs'),
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    theme: AppTheme.light(),
    home: PortalScreen(session: s, opener: RecordingOpener(), push: const PushRegistrar(source: NoPushTokenSource(), enabled: false)),
  ));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets('pet owner gets pet ID cards and appointments, no herd tabs', (WidgetTester tester) async {
    await _pumpPortal(tester, _server(animals: <Map<String, dynamic>>[
      <String, dynamic>{'id': 'a1', 'name': 'Reks', 'species': 'Pas', 'breed': 'Labrador', 'sex': 'male', 'age': '3 god.', 'microchip': '941000012345678', 'weight_kg': '28.40'},
    ]));

    expect(find.widgetWithText(Tab, 'Ljubimci'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Termini'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Gazdinstva'), findsNothing);
    expect(find.widgetWithText(Tab, 'Karence'), findsNothing);
    expect(find.text('Reks'), findsOneWidget);
    expect(find.text('ID KARTICA LJUBIMCA'), findsOneWidget);
    expect(find.textContaining('941000012345678', findRichText: true), findsOneWidget);
    expect(find.textContaining('28.4 kg', findRichText: true), findsOneWidget);
  });

  testWidgets('farmer gets farms and withdrawals first, no pet tab', (WidgetTester tester) async {
    await _pumpPortal(tester, _server(farms: <Map<String, dynamic>>[
      <String, dynamic>{
        'id': 3,
        'name': 'Farma Salihović',
        'city': 'Livno',
        'herds': <Map<String, dynamic>>[
          <String, dynamic>{'id': 1, 'name': 'Muzne krave', 'species': 'Govedo', 'head_count': 12},
        ],
      },
    ]));

    expect(find.widgetWithText(Tab, 'Gazdinstva'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Karence'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Ljubimci'), findsNothing);
    expect(find.text('Farma Salihović'), findsOneWidget);
    expect(find.textContaining('Muzne krave'), findsOneWidget);
    expect(find.textContaining('12 grla'), findsOneWidget);
  });

  testWidgets('owner with pets and farms gets both sets of tabs', (WidgetTester tester) async {
    await _pumpPortal(tester, _server(
      animals: <Map<String, dynamic>>[<String, dynamic>{'id': 'a1', 'name': 'Reks', 'species': 'Pas'}],
      farms: <Map<String, dynamic>>[<String, dynamic>{'id': 3, 'name': 'Farma', 'herds': <dynamic>[]}],
    ));
    expect(find.widgetWithText(Tab, 'Ljubimci'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Gazdinstva'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Karence'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Uzorci'), findsOneWidget);
  });

  testWidgets('a failing farms endpoint does not break pet owners', (WidgetTester tester) async {
    final FakeServer s = _server(animals: <Map<String, dynamic>>[<String, dynamic>{'id': 'a1', 'name': 'Reks', 'species': 'Pas'}]);
    s.routes['GET /api/portal/farms'] = (_) => json(<String, dynamic>{}, 500);
    await _pumpPortal(tester, s);
    expect(find.widgetWithText(Tab, 'Ljubimci'), findsOneWidget);
    expect(find.widgetWithText(Tab, 'Gazdinstva'), findsNothing);
  });

  testWidgets('signed-out portal shows the login screen and never touches the API', (WidgetTester tester) async {
    final FakeServer s = _server();
    await _pumpPortal(tester, s, session: PortalSession(store: MemoryTokenStore(), client: s.client, baseUrl: testBase));
    expect(find.text('Prijava vlasnika'), findsOneWidget);
    expect(s.requests, isEmpty);
  });

  testWidgets('a 401 on first load signs the owner out', (WidgetTester tester) async {
    final FakeServer s = _server();
    s.routes['GET /api/portal/animals'] = (_) => json(<String, dynamic>{'message': 'Unauthenticated.'}, 401);
    await _pumpPortal(tester, s);
    expect(find.text('Prijava vlasnika'), findsOneWidget);
  });

  testWidgets('bell shows the unread count and the list marks a notice read', (WidgetTester tester) async {
    final FakeServer s = _server(animals: <Map<String, dynamic>>[<String, dynamic>{'id': 'a1', 'name': 'Reks', 'species': 'Pas'}]);
    s.routes['POST /api/portal/notifications/n1/read'] = (_) => json(<String, dynamic>{'read': true});
    s.routes['GET /api/portal/samples/1'] = (_) => json(<String, dynamic>{'data': <String, dynamic>{'id': 1, 'sample_code': 'U-1', 'status': 'received'}});
    await _pumpPortal(tester, s);

    expect(find.text('1'), findsWidgets); // značka na zvoncu
    await tester.tap(find.byIcon(Icons.notifications_outlined));
    await tester.pumpAndSettle();
    expect(find.text('Nalaz je spreman'), findsOneWidget);
    expect(find.text('Staro'), findsOneWidget);

    await tester.tap(find.text('Nalaz je spreman'));
    await tester.pumpAndSettle();
    expect(s.requests.any((r) => r.method == 'POST' && r.url.path.endsWith('/notifications/n1/read')), isTrue);
    expect(find.text('Primljen'), findsWidgets); // otvoren detalj uzorka
  });
}
