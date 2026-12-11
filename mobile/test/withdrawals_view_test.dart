import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/models/withdrawal.dart';
import 'package:veterinarian_saas_mobile/screens/portal/withdrawals_tab.dart';

import 'support/harness.dart';

Map<String, dynamic> _line(DateTime until) => <String, dynamic>{'until': until.toUtc().toIso8601String(), 'active': true, 'days_left': 0};

void main() {
  final DateTime now = DateTime(2026, 12, 11, 10);

  WithdrawalList list(List<Map<String, dynamic>> rows) => WithdrawalList.fromJson(<String, dynamic>{'data': rows});

  testWidgets('active withdrawal shows banner, days left per product and the not-legal-advice note', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(
      WithdrawalsView(
        now: now,
        list: list(<Map<String, dynamic>>[
          <String, dynamic>{
            'id': 1,
            'farm_id': 1,
            'product_name': 'Amoksicilin 15%',
            'administered_at': '2026-12-08T08:00:00Z',
            'meat': _line(DateTime(2026, 12, 20, 10)),
            'milk': _line(DateTime(2026, 12, 14, 10)),
            'eggs': null,
          },
        ]),
      ),
      server: FakeServer(<String, Handler>{}),
    ));

    expect(find.text('1 aktivna karenca'), findsOneWidget);
    expect(find.text('Amoksicilin 15%'), findsOneWidget);
    expect(find.text('Meso'), findsOneWidget);
    expect(find.text('Mlijeko'), findsOneWidget);
    expect(find.text('Jaja'), findsNothing);
    expect(find.text('Još 9 dana'), findsOneWidget);
    expect(find.text('Još 3 dana'), findsOneWidget);
    expect(find.textContaining('ne pravni savjet'), findsOneWidget);
    expect(find.textContaining('Ne prodavati do 20.12.2026'), findsOneWidget);
  });

  testWidgets('an ended withdrawal is listed separately and not counted as active', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(
      WithdrawalsView(
        now: now,
        list: list(<Map<String, dynamic>>[
          <String, dynamic>{'id': 2, 'product_name': 'Ivermektin', 'milk': _line(DateTime(2026, 12, 1)), 'meat': null, 'eggs': null},
        ]),
      ),
      server: FakeServer(<String, Handler>{}),
    ));

    expect(find.text('Nema aktivnih karenci'), findsOneWidget);
    expect(find.text('Istekle'), findsOneWidget);
    expect(find.text('Istekla'), findsOneWidget);
    expect(find.textContaining('ne pravni savjet'), findsOneWidget);
  });

  testWidgets('filtering by farm hides other farms but keeps rows without a farm id', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(
      WithdrawalsView(
        now: now,
        farmId: '1',
        list: list(<Map<String, dynamic>>[
          <String, dynamic>{'id': 1, 'farm_id': 1, 'product_name': 'Moja farma', 'milk': _line(DateTime(2026, 12, 14))},
          <String, dynamic>{'id': 2, 'farm_id': 2, 'product_name': 'Druga farma', 'milk': _line(DateTime(2026, 12, 14))},
        ]),
      ),
      server: FakeServer(<String, Handler>{}),
    ));
    expect(find.text('Moja farma'), findsOneWidget);
    expect(find.text('Druga farma'), findsNothing);
  });

  testWidgets('English copy keeps the same meaning', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(
      WithdrawalsView(now: now, list: list(<Map<String, dynamic>>[
        <String, dynamic>{'id': 1, 'product_name': 'X', 'milk': _line(DateTime(2026, 12, 12, 10))},
      ])),
      server: FakeServer(<String, Handler>{}),
      locale: const Locale('en'),
    ));
    expect(find.text('1 day left'), findsOneWidget);
    expect(find.textContaining('not legal advice'), findsOneWidget);
  });
}
