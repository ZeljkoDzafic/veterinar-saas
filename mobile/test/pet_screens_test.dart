import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/models/animal.dart';
import 'package:veterinarian_saas_mobile/screens/portal/pet_detail_screen.dart';
import 'package:veterinarian_saas_mobile/screens/portal/reminders_tab.dart';
import 'package:veterinarian_saas_mobile/widgets/animal_silhouette.dart';
import 'package:veterinarian_saas_mobile/widgets/owner_widgets.dart';

import 'support/harness.dart';

void main() {
  const Animal cat = Animal(id: 'a2', name: 'Mica', species: 'Mačka', breed: 'Domaća', sex: 'female', microchip: '985112000111222', age: '2 god.', weightKg: 4.2);

  testWidgets('PetIdCard shows name, breed, chip, age, weight and a cat silhouette', (WidgetTester tester) async {
    await tester.pumpWidget(scoped(const PetIdCard(animal: cat), server: FakeServer(<String, Handler>{})));
    expect(find.text('Mica'), findsOneWidget);
    expect(find.textContaining('Mačka · Domaća · Ženka'), findsOneWidget);
    expect(find.textContaining('985112000111222', findRichText: true), findsOneWidget);
    expect(find.textContaining('4.2 kg', findRichText: true), findsOneWidget);
    final AnimalSilhouette s = tester.widget(find.byType(AnimalSilhouette));
    expect(s.kind, PetSilhouette.cat);
  });

  testWidgets('every silhouette paints without error', (WidgetTester tester) async {
    for (final PetSilhouette k in PetSilhouette.values) {
      await tester.pumpWidget(scoped(AnimalSilhouette(kind: k, size: 80), server: FakeServer(<String, Handler>{})));
      expect(tester.takeException(), isNull);
    }
  });

  testWidgets('pet detail lists vaccinations (overdue flagged), dewormings, weights and medications for THIS pet only', (WidgetTester tester) async {
    tester.view.physicalSize = const Size(900, 3200);
    tester.view.devicePixelRatio = 2;
    addTearDown(tester.view.reset);
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/vaccinations': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 1, 'animal': 'Mica', 'vaccine': 'Trivalentna', 'administered_at': '2025-01-10T00:00:00Z', 'next_due_at': dateIn(const Duration(days: -5)), 'is_due': true, 'is_overdue': true},
              <String, dynamic>{'id': 2, 'animal': 'Reks', 'vaccine': 'Bjesnoća', 'administered_at': '2025-01-10T00:00:00Z'},
            ]
          }),
      'GET /api/portal/dewormings': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 1, 'animal': 'Mica', 'product_name': 'Milbemax', 'administered_at': '2026-10-01T00:00:00Z', 'next_due_at': dateIn(const Duration(days: 40))}
            ]
          }),
      'GET /api/portal/animals/a2/weights': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'recorded_at': '2026-12-01T00:00:00Z', 'weight_kg': '4.20'},
              <String, dynamic>{'recorded_at': '2026-06-01T00:00:00Z', 'weight_kg': '3.80'},
            ]
          }),
      'GET /api/portal/medications': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'id': 1, 'animal': 'Mica', 'name': 'Prednizolon', 'dose': '5 mg', 'frequency': '2x dnevno'}
            ]
          }),
    });
    await tester.pumpWidget(scoped(const PetDetailScreen(animal: cat), server: server));
    await tester.pumpAndSettle();

    expect(find.text('Trivalentna'), findsOneWidget);
    expect(find.text('Bjesnoća'), findsNothing); // vakcinacija drugog ljubimca
    expect(find.textContaining('Kasni'), findsOneWidget);
    expect(find.text('Milbemax'), findsOneWidget);
    expect(find.text('4.2 kg  ·  01.12.2026'), findsOneWidget);
    expect(find.text('Prednizolon'), findsOneWidget);
  });

  testWidgets('reminders are ribbons with days left; overdue ones say so', (WidgetTester tester) async {
    final FakeServer server = FakeServer(<String, Handler>{
      'GET /api/portal/reminders': (_) => json(<String, dynamic>{
            'data': <dynamic>[
              <String, dynamic>{'kind': 'pet_vaccination', 'subject': 'Mica', 'title': 'Bjesnoća', 'due_at': dateIn(const Duration(days: -3)), 'overdue': true},
              <String, dynamic>{'kind': 'expected_calving', 'subject': 'BA123', 'title': null, 'due_at': dateIn(const Duration(days: 12)), 'overdue': false},
            ]
          }),
    });
    await tester.pumpWidget(scoped(const RemindersTab(), server: server));
    await tester.pumpAndSettle();
    expect(find.text('Vakcinacija'), findsOneWidget);
    expect(find.text('Očekivano teljenje'), findsOneWidget);
    expect(find.textContaining('Kasni'), findsOneWidget);
    expect(find.textContaining('Za 12 dana'), findsOneWidget);
  });
}
