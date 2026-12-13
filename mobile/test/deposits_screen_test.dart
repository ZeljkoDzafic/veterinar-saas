import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:veterinarian_saas_mobile/api/portal_api.dart';
import 'package:veterinarian_saas_mobile/models/deposit_package.dart';
import 'package:veterinarian_saas_mobile/screens/portal/account_request_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/deposits_screen.dart';

import 'support/harness.dart';

void main() {
  test('deposit and package models read decimals as strings and tolerate missing fields', () {
    final AppointmentDeposit d = AppointmentDeposit.fromJson(<String, dynamic>{'id': 7, 'status': 'pending', 'amount': '20.00', 'currency': 'BAM', 'pay_at_reception': true});
    expect(d.id, '7');
    expect(d.isPending, isTrue);
    expect(d.amount, '20.00');
    expect(d.dueAt, isNull);

    final OwnerPackage p = OwnerPackage.fromJson(<String, dynamic>{'id': 3, 'name': 'Paket 5', 'status': 'active', 'sessions_total': 5, 'sessions_used': 2});
    expect(p.sessionsLeft, 3, reason: 'derived when the server omits it');
    expect(p.expiresAt, isNull);
  });

  testWidgets('the screen lists deposits and packages with status labels', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(900, 2400);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/deposits': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 1, 'status': 'pending', 'amount': '20.00', 'currency': 'BAM', 'service': 'Operacija', 'starts_at': isoIn(const Duration(days: 3)), 'due_at': isoIn(const Duration(days: 1)), 'pay_at_reception': true},
              <String, dynamic>{'id': 2, 'status': 'refunded', 'amount': '10.00', 'currency': 'BAM'},
            ],
          }),
      'GET /api/portal/packages': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 9, 'name': 'Paket 5 pregleda', 'status': 'active', 'sessions_total': 5, 'sessions_used': 2, 'sessions_left': 3, 'expires_at': isoIn(const Duration(days: 20))},
            ],
          }),
    });

    await tester.pumpWidget(scoped(const DepositsScreen(), server: server));
    await tester.pumpAndSettle();

    expect(find.text('20.00 BAM'), findsOneWidget);
    expect(find.text('Čeka uplatu'), findsOneWidget);
    expect(find.text('Vraćeno'), findsOneWidget);
    expect(find.text('Paket 5 pregleda'), findsOneWidget);
    expect(find.textContaining('Iskorišteno 2 od 5, preostalo 3'), findsOneWidget);
    expect(find.textContaining('Uplatite na recepciji ambulante.'), findsOneWidget);
  });

  testWidgets('a 404 (feature off for the practice) shows an explanation, not an error', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(const DepositsScreen(), server: FakeServer(<String, Handler>{})));
    await tester.pumpAndSettle();

    expect(find.text('Depoziti i paketi nisu dostupni u vašoj ambulanti.'), findsOneWidget);
  });

  testWidgets('account request: invalid e-mail is refused locally, a valid one gives the neutral answer for any address', (WidgetTester tester) async {
    final FakeServer server = FakeServer(<String, Handler>{
      'POST /api/public/owner-requests': (http.Request r) => json(<String, dynamic>{'message': 'ok'}, 202),
    });
    final PortalAuthApi auth = PortalAuthApi(client: server.client, baseUrl: testBase);
    await tester.pumpWidget(scoped(AccountRequestScreen(authApi: auth), server: server));

    await tester.enterText(find.byType(TextField), 'nije-adresa');
    await tester.tap(find.text('Zatraži brisanje naloga'));
    await tester.pumpAndSettle();
    expect(find.text('Unesite ispravnu e-adresu.'), findsOneWidget);
    expect(server.requests, isEmpty);

    await tester.enterText(find.byType(TextField), 'ana@example.test');
    await tester.tap(find.text('Zatraži brisanje naloga'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Ako za ovu adresu postoji nalog vlasnika'), findsOneWidget);
    expect(server.requests.single.body, contains('"kind":"delete"'));
    expect(server.requests.single.headers.containsKey('Authorization'), isFalse, reason: 'the request needs no token');
  });
}
