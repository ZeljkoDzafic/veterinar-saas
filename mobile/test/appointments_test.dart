import 'package:http/http.dart' as http;
import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/screens/portal/appointments_tab.dart';

import 'support/harness.dart';

FakeServer _server({int cancelStatus = 200}) => FakeServer(<String, Handler>{
      'GET /api/portal/appointments': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 7, 'status': 'confirmed', 'starts_at': isoIn(const Duration(days: 3)), 'service': 'Pregled', 'animal': 'Reks', 'practitioner': 'dr. Kovač'},
              <String, dynamic>{'id': 8, 'status': 'completed', 'starts_at': isoIn(const Duration(days: -30)), 'service': 'Vakcinacija', 'animal': 'Reks'},
            ]
          }),
      'POST /api/portal/appointments/7/cancel': (r) => cancelStatus == 200
          ? json(<String, dynamic>{'message': 'Termin je otkazan.'})
          : json(<String, dynamic>{'message': 'Termin se više ne može otkazati putem portala. Pozovite ambulantu.'}, cancelStatus),
      'GET /api/portal/appointments/7/ics': (_) => http.Response('BEGIN:VCALENDAR\nEND:VCALENDAR', 200),
    });

void main() {
  void bigScreen(WidgetTester t) {
    t.view.physicalSize = const Size(900, 1800);
    t.view.devicePixelRatio = 2;
    addTearDown(t.view.reset);
  }

  testWidgets('splits upcoming and past, uses the word termin', (WidgetTester tester) async {
    bigScreen(tester);
    await tester.pumpWidget(scoped(const AppointmentsTab(), server: _server()));
    await tester.pumpAndSettle();
    expect(find.text('Nadolazeći'), findsOneWidget);
    expect(find.text('Prošli'), findsOneWidget);
    expect(find.text('Pregled · Reks'), findsOneWidget);
    expect(find.text('Kod: dr. Kovač'), findsOneWidget);
    expect(find.text('Otkaži termin'), findsOneWidget); // samo za nadolazeći
    expect(find.textContaining('čas'), findsNothing);
  });

  testWidgets('cancel asks for confirmation, sends the reason and reloads', (WidgetTester tester) async {
    bigScreen(tester);
    final FakeServer server = _server();
    await tester.pumpWidget(scoped(const AppointmentsTab(), server: server));
    await tester.pumpAndSettle();

    await tester.tap(find.text('Otkaži termin'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'Bolestan sam');
    await tester.tap(find.widgetWithText(FilledButton, 'Otkaži termin'));
    await tester.pumpAndSettle();

    final cancel = server.requests.firstWhere((r) => r.method == 'POST');
    expect(jsonDecode(cancel.body), <String, dynamic>{'reason': 'Bolestan sam'});
    expect(find.text('Termin otkazan'), findsOneWidget);
    expect(server.requests.where((r) => r.method == 'GET' && r.url.path.endsWith('/appointments')).length, 2); // ponovo učitano
  });

  testWidgets('a 422 shows the server explanation and keeps the appointment', (WidgetTester tester) async {
    bigScreen(tester);
    await tester.pumpWidget(scoped(const AppointmentsTab(), server: _server(cancelStatus: 422)));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Otkaži termin'));
    await tester.pumpAndSettle();
    await tester.tap(find.widgetWithText(FilledButton, 'Otkaži termin'));
    await tester.pumpAndSettle();
    expect(find.textContaining('Pozovite ambulantu'), findsOneWidget);
    expect(find.text('Pregled · Reks'), findsOneWidget);
  });

  testWidgets('add to calendar downloads the ICS and hands it to the opener', (WidgetTester tester) async {
    bigScreen(tester);
    final RecordingOpener opener = RecordingOpener();
    await tester.pumpWidget(scoped(const AppointmentsTab(), server: _server(), opener: opener));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Dodaj u kalendar'));
    await tester.pumpAndSettle();
    expect(opener.opened.single, 'termin-7.ics');
    expect(utf8.decode(opener.bytes.single), startsWith('BEGIN:VCALENDAR'));
  });
}
