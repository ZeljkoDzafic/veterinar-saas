import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/l10n/app_localizations.dart';
import 'package:veterinarian_saas_mobile/screens/portal/login_screen.dart';
import 'package:veterinarian_saas_mobile/session/portal_session.dart';
import 'package:veterinarian_saas_mobile/theme/app_theme.dart';

import 'support/harness.dart';

Future<PortalSession> _pump(WidgetTester tester, FakeServer server, MemoryTokenStore store) async {
  tester.view.physicalSize = const Size(900, 1800);
  tester.view.devicePixelRatio = 2;
  addTearDown(tester.view.reset);
  final PortalSession session = PortalSession(store: store, client: server.client, baseUrl: testBase);
  await tester.pumpWidget(MaterialApp(
    locale: const Locale('bs'),
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    theme: AppTheme.light(),
    home: LoginScreen(session: session),
  ));
  return session;
}

void main() {
  testWidgets('phone then code signs in and stores the token', (WidgetTester tester) async {
    final MemoryTokenStore store = MemoryTokenStore();
    final FakeServer server = FakeServer(<String, Handler>{
      'POST /api/portal/auth/otp/send': (_) => json(<String, dynamic>{'message': 'x'}),
      'POST /api/portal/auth/otp/verify': (_) => json(<String, dynamic>{
            'data': <String, dynamic>{'token': '1|secret', 'owner': <String, dynamic>{'id': 1, 'name': 'Amra'}}
          }),
    });
    final PortalSession session = await _pump(tester, server, store);

    await tester.enterText(find.byType(TextField).first, '+387 61 111 222');
    await tester.tap(find.text('Pošalji kod'));
    await tester.pumpAndSettle();
    expect(jsonDecode(server.requests.single.body)['phone'], '+387 61 111 222');
    expect(find.textContaining('Ako za ovaj broj postoji račun, kod je poslan.'), findsOneWidget);
    expect(find.textContaining('poveže kanal'), findsOneWidget);

    await tester.enterText(find.byType(TextField).last, '123456');
    await tester.tap(find.text('Verifikuj'));
    await tester.pumpAndSettle();

    expect(session.status, SessionStatus.signedIn);
    expect(await store.read(), '1|secret');
  });

  testWidgets('a wrong code shows the server-neutral error and stays signed out', (WidgetTester tester) async {
    final MemoryTokenStore store = MemoryTokenStore();
    final FakeServer server = FakeServer(<String, Handler>{
      'POST /api/portal/auth/otp/send': (_) => json(<String, dynamic>{'message': 'x'}),
      'POST /api/portal/auth/otp/verify': (_) => json(<String, dynamic>{'message': 'Nevažeći ili istekao kod.'}, 401),
    });
    final PortalSession session = await _pump(tester, server, store);

    await tester.enterText(find.byType(TextField).first, '061111222');
    await tester.tap(find.text('Pošalji kod'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField).last, '000000');
    await tester.tap(find.text('Verifikuj'));
    await tester.pumpAndSettle();

    expect(find.byKey(const Key('login-error')), findsOneWidget);
    expect(find.text('Nevažeći ili istekao kod.'), findsOneWidget);
    expect(session.status, isNot(SessionStatus.signedIn));
    expect(await store.read(), isNull);
  });

  testWidgets('rate limit (429) is reported', (WidgetTester tester) async {
    final FakeServer server = FakeServer(<String, Handler>{'POST /api/portal/auth/otp/send': (_) => json(<String, dynamic>{'message': 'x'}, 429)});
    await _pump(tester, server, MemoryTokenStore());
    await tester.enterText(find.byType(TextField).first, '061111222');
    await tester.tap(find.text('Pošalji kod'));
    await tester.pumpAndSettle();
    expect(find.text('Previše pokušaja. Pokušajte kasnije.'), findsOneWidget);
  });
}
