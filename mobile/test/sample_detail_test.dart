import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:veterinarian_saas_mobile/models/lab_sample.dart';
import 'package:veterinarian_saas_mobile/screens/portal/sample_detail_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/samples_tab.dart';

import 'support/harness.dart';

LabSample _completed() => LabSample.fromJson(<String, dynamic>{
      'id': 9,
      'sample_code': 'U-2026-001',
      'sample_type': 'Mlijeko',
      'subject': 'Gazdinstvo Salihović',
      'collected_at': '2026-12-01T08:00:00Z',
      'external_lab_name': 'Veterinarski institut',
      'status': 'completed',
      'has_pdf': true,
      'document_id': 14,
      'veterinarian_note': 'Ponoviti uzorkovanje za 14 dana.',
      'disclaimer': 'Rezultati su informativni i nisu dijagnoza; tumačenje daje vaš veterinar.',
      'results': <Map<String, dynamic>>[
        <String, dynamic>{'name': 'SCC', 'value': '620', 'unit': 'x1000/ml', 'ref_low': '0', 'ref_high': '400', 'flag': 'H'},
        <String, dynamic>{'name': 'Hemoglobin', 'value': '5', 'unit': 'g/dl', 'ref_low': '12', 'ref_high': '18', 'flag': 'LL'},
        <String, dynamic>{'name': 'Brucella', 'value': 'negativno', 'unit': '', 'ref_low': '', 'ref_high': '', 'flag': 'N'},
      ],
    });

void main() {
  testWidgets('completed sample shows values, references, flags, vet note and the disclaimer', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(800, 2400);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);

    await tester.pumpWidget(scoped(SampleDetailView(sample: _completed()), server: FakeServer(<String, Handler>{})));

    expect(find.text('U-2026-001'), findsOneWidget);
    expect(find.text('Gotov'), findsOneWidget);
    expect(find.text('620 x1000/ml'), findsOneWidget);
    expect(find.text('Referenca: 0 – 400'), findsOneWidget);
    expect(find.text('Referenca: 12 – 18'), findsOneWidget);
    expect(find.text('Povišeno'), findsOneWidget);
    expect(find.text('Jako sniženo'), findsOneWidget);
    expect(find.text('Normalno'), findsOneWidget);
    expect(find.text('2 rezultata van referentnih vrijednosti'), findsOneWidget);
    expect(find.text('Ponoviti uzorkovanje za 14 dana.'), findsOneWidget);
    expect(find.textContaining('nisu dijagnoza'), findsOneWidget);
  });

  testWidgets('PDF button downloads the result document and opens it', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(800, 2400);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);
    final RecordingOpener opener = RecordingOpener();
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/documents/14/download': (_) => http.Response.bytes(<int>[37, 80, 68, 70], 200),
    });

    await tester.pumpWidget(scoped(SampleDetailView(sample: _completed()), server: server, opener: opener));
    await tester.tap(find.text('Otvori PDF nalaz'));
    await tester.pumpAndSettle();

    expect(server.requests.single.url.path, '/api/portal/documents/14/download');
    expect(opener.opened.single, 'nalaz-U-2026-001.pdf');
    expect(opener.bytes.single, <int>[37, 80, 68, 70]);
  });

  testWidgets('a sample still in the lab shows a pending message and no PDF button', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(
      SampleDetailView(sample: LabSample.fromJson(<String, dynamic>{'id': 1, 'sample_code': 'S-1', 'status': 'sent_to_lab'})),
      server: FakeServer(<String, Handler>{}),
    ));
    expect(find.text('Poslat laboratoriju'), findsWidgets);
    expect(find.textContaining('Rezultati će se pojaviti'), findsOneWidget);
    expect(find.text('Otvori PDF nalaz'), findsNothing);
  });

  testWidgets('samples list loads from the API and flags abnormal results', (WidgetTester tester) async {
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/samples': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 9, 'sample_code': 'U-1', 'status': 'completed', 'has_abnormal_results': true, 'subject': 'Reks', 'collected_at': '2026-12-01T08:00:00Z'},
              <String, dynamic>{'id': 10, 'sample_code': 'U-2', 'status': 'received', 'has_abnormal_results': false},
            ]
          }),
    });
    await tester.pumpWidget(scoped(const SamplesTab(), server: server));
    await tester.pumpAndSettle();
    expect(find.text('U-1'), findsOneWidget);
    expect(find.text('U-2'), findsOneWidget);
    expect(find.text('Obratite pažnju'), findsOneWidget);
    expect(find.text('Primljen'), findsOneWidget);
  });

  testWidgets('empty samples list shows the empty state', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(const SamplesTab(), server: FakeServer(<String, Handler>{'GET /api/portal/samples': (_) => json(<String, dynamic>{'data': <dynamic>[]})})));
    await tester.pumpAndSettle();
    expect(find.text('Nema uzoraka'), findsOneWidget);
  });

  testWidgets('a failing request offers retry', (WidgetTester tester) async {
    int calls = 0;
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/samples': (_) {
        calls++;
        return calls == 1 ? json(<String, dynamic>{}, 500) : json(<String, dynamic>{'data': <dynamic>[]});
      },
    });
    await tester.pumpWidget(scoped(const SamplesTab(), server: server));
    await tester.pumpAndSettle();
    expect(find.text('Podaci se nisu učitali.'), findsOneWidget);
    await tester.tap(find.text('Pokušaj ponovo'));
    await tester.pumpAndSettle();
    expect(find.text('Nema uzoraka'), findsOneWidget);
  });
}
