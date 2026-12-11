import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/models/animal.dart';
import 'package:veterinarian_saas_mobile/models/farm.dart';
import 'package:veterinarian_saas_mobile/models/json_util.dart';
import 'package:veterinarian_saas_mobile/models/lab_sample.dart';
import 'package:veterinarian_saas_mobile/models/owner_feed.dart';
import 'package:veterinarian_saas_mobile/models/vaccination.dart';
import 'package:veterinarian_saas_mobile/models/withdrawal.dart';

void main() {
  group('json util', () {
    test('tolerates decimal strings, numeric ids and bad dates', () {
      expect(asDouble('12.50'), 12.5);
      expect(asDouble('12,5'), 12.5);
      expect(asDouble('abc'), isNull);
      expect(asString(7), '7');
      expect(asString(''), isNull);
      expect(asDate('nije datum'), isNull);
      expect(asDate('2026-12-11'), DateTime(2026, 12, 11));
      expect(asBool(1), isTrue);
      expect(asBool(null), isFalse);
    });
  });

  group('Animal', () {
    test('parses the portal shape with string weight and alerts', () {
      final Animal a = Animal.fromJson(<String, dynamic>{
        'id': 'a1',
        'name': 'Reks',
        'species': 'Pas',
        'breed': 'Labrador',
        'sex': 'male',
        'age': '3 god.',
        'microchip': '941000012345678',
        'weight_kg': '28.40',
        'is_sterilized': true,
        'medical_alerts': <String>['Alergija na penicilin'],
      });
      expect(a.weightKg, 28.4);
      expect(a.isSterilized, isTrue);
      expect(a.medicalAlerts, <String>['Alergija na penicilin']);
      expect(a.silhouette, PetSilhouette.dog);
    });

    test('silhouette is chosen from the localized species name', () {
      expect(silhouetteForSpecies('Mačka'), PetSilhouette.cat);
      expect(silhouetteForSpecies('Cat'), PetSilhouette.cat);
      expect(silhouetteForSpecies('Govedo'), PetSilhouette.cow);
      expect(silhouetteForSpecies('Konj'), PetSilhouette.horse);
      expect(silhouetteForSpecies('Papagaj'), PetSilhouette.other);
      expect(silhouetteForSpecies(null), PetSilhouette.other);
    });
  });

  group('Withdrawal', () {
    final DateTime now = DateTime(2026, 12, 11, 10);

    Map<String, dynamic> line(DateTime until, {bool active = true}) =>
        <String, dynamic>{'until': until.toUtc().toIso8601String(), 'active': active, 'days_left': 99};

    test('days remaining are recomputed locally and never negative', () {
      final WithdrawalLine l = WithdrawalLine.tryParse(line(DateTime(2026, 12, 14, 10)))!;
      expect(l.daysRemaining(now), 3);
      expect(l.isActiveAt(now), isTrue);
      expect(l.daysRemaining(DateTime(2026, 12, 20)), 0);
      expect(l.isActiveAt(DateTime(2026, 12, 20)), isFalse);
    });

    test('less than a day left still shows 1 day', () {
      final WithdrawalLine l = WithdrawalLine.tryParse(line(DateTime(2026, 12, 11, 20)))!;
      expect(l.daysRemaining(now), 1);
    });

    test('falls back to the server days_left when there is no date', () {
      final WithdrawalLine l = WithdrawalLine.tryParse(<String, dynamic>{'active': true, 'days_left': 4})!;
      expect(l.daysRemaining(now), 4);
      expect(l.isActiveAt(now), isTrue);
    });

    test('list parses disclaimer and picks the latest end among active lines', () {
      final WithdrawalList list = WithdrawalList.fromJson(<String, dynamic>{
        'disclaimer': 'Pomoć, ne pravni savjet.',
        'data': <Map<String, dynamic>>[
          <String, dynamic>{
            'id': 5,
            'farm_id': 2,
            'product_name': 'Amoksicilin',
            'administered_at': '2026-12-08T08:00:00Z',
            'meat': line(DateTime(2026, 12, 20)),
            'milk': line(DateTime(2026, 12, 14)),
            'eggs': null,
            'active': true,
          },
        ],
      });
      final Withdrawal w = list.items.single;
      expect(list.disclaimer, contains('ne pravni savjet'));
      expect(w.farmId, '2');
      expect(w.lines, hasLength(2));
      expect(w.isActiveAt(now), isTrue);
      expect(w.latestUntil(now)!.toLocal().day, 20);
      expect(w.isActiveAt(DateTime(2026, 12, 25)), isFalse);
    });
  });

  group('LabSample', () {
    test('parses results with references and flags', () {
      final LabSample s = LabSample.fromJson(<String, dynamic>{
        'id': 9,
        'sample_code': 'U-2026-001',
        'status': 'completed',
        'has_pdf': true,
        'document_id': 14,
        'tests_requested': <String>['SCC', 'Brucella'],
        'results': <Map<String, dynamic>>[
          <String, dynamic>{'name': 'SCC', 'value': '620', 'unit': 'x1000/ml', 'ref_low': '0', 'ref_high': '400', 'flag': 'h'},
          <String, dynamic>{'name': 'Brucella', 'value': 'negativno', 'unit': '', 'ref_low': '', 'ref_high': '', 'flag': 'N'},
        ],
      });
      expect(s.isCompleted, isTrue);
      expect(s.documentId, '14');
      expect(s.testsRequested, hasLength(2));
      final LabResultRow scc = s.results.first;
      expect(scc.flag, 'H');
      expect(scc.isAbnormal, isTrue);
      expect(scc.referenceRange, '0 – 400');
      final LabResultRow bru = s.results.last;
      expect(bru.isAbnormal, isFalse);
      expect(bru.referenceRange, isNull);
      expect(bru.unit, isNull);
    });

    test('one-sided references and critical flags', () {
      expect(const LabResultRow(name: 'x', refLow: '5').referenceRange, '≥ 5');
      expect(const LabResultRow(name: 'x', refHigh: '9').referenceRange, '≤ 9');
      expect(const LabResultRow(name: 'x', flag: 'LL').isCritical, isTrue);
      expect(const LabResultRow(name: 'x', flag: 'H').isCritical, isFalse);
    });

    test('list item without results parses', () {
      final LabSample s = LabSample.fromJson(<String, dynamic>{'id': 'a', 'status': 'in_progress'});
      expect(s.results, isEmpty);
      expect(s.isCompleted, isFalse);
    });
  });

  group('farm models', () {
    test('Farm sums herd head counts', () {
      final Farm f = Farm.fromJson(<String, dynamic>{
        'id': 1,
        'name': 'Salihović',
        'herds': <Map<String, dynamic>>[
          <String, dynamic>{'id': 1, 'name': 'Muzne krave', 'species': 'Govedo', 'head_count': 12},
          <String, dynamic>{'id': 2, 'name': 'Junad', 'head_count': 5},
        ],
      });
      expect(f.totalHeadCount, 17);
      expect(f.herds.first.species, 'Govedo');
    });

    test('events parse optional fields', () {
      final HerdHealthEvent e = HerdHealthEvent.fromJson(<String, dynamic>{'id': 1, 'type': 'vaccination', 'title': 'IBR', 'next_due_at': '2027-03-01'});
      expect(e.nextDueAt, DateTime(2027, 3, 1));
      final ReproductiveEvent r = ReproductiveEvent.fromJson(<String, dynamic>{'id': 1, 'type': 'insemination', 'ear_tag': 'BA123', 'expected_calving_date': '2027-09-10'});
      expect(r.earTag, 'BA123');
      expect(r.expectedCalvingDate, DateTime(2027, 9, 10));
    });
  });

  group('feed models', () {
    test('Reminder days until and herd detection', () {
      final DateTime now = DateTime(2026, 12, 11);
      final Reminder r = Reminder.fromJson(<String, dynamic>{'kind': 'expected_calving', 'subject': 'BA1', 'due_at': '2026-12-18', 'overdue': false});
      expect(r.isHerd, isTrue);
      expect(r.daysUntil(now), 7);
      final Reminder late = Reminder.fromJson(<String, dynamic>{'kind': 'pet_vaccination', 'due_at': '2026-12-01', 'overdue': true});
      expect(late.isHerd, isFalse);
      expect(late.daysUntil(now), -10);
    });

    test('notification carries the sample id from data', () {
      final OwnerNotification n = OwnerNotification.fromJson(<String, dynamic>{
        'id': 'u1',
        'title': 'Nalaz je spreman',
        'data': <String, dynamic>{'sample_id': 9},
        'read_at': null,
      });
      expect(n.sampleId, '9');
      expect(n.isRead, isFalse);
    });

    test('owner kind is derived from data', () {
      expect(ownerKindFor(animalCount: 2, farmCount: 0), OwnerKind.pet);
      expect(ownerKindFor(animalCount: 0, farmCount: 1), OwnerKind.farmer);
      expect(ownerKindFor(animalCount: 1, farmCount: 1), OwnerKind.both);
      expect(ownerKindFor(animalCount: 0, farmCount: 0), OwnerKind.empty);
    });

    test('weight entries without a weight are dropped', () {
      expect(WeightEntry.tryParse(<String, dynamic>{'recorded_at': '2026-01-01'}), isNull);
      expect(WeightEntry.tryParse(<String, dynamic>{'recorded_at': '2026-01-01', 'weight_kg': '9.5'})!.weightKg, 9.5);
    });
  });
}
