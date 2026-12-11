import 'json_util.dart';

/// Podsjetnik (`GET /portal/reminders`): `kind` je npr. `pet_vaccination`, `pet_deworming`,
/// `herd_vaccination`, `herd_treatment`, `expected_calving`.
class Reminder {
  const Reminder({required this.kind, this.subject, this.title, this.dueAt, this.overdue = false});

  final String kind;
  final String? subject;
  final String? title;
  final DateTime? dueAt;
  final bool overdue;

  factory Reminder.fromJson(Map<String, dynamic> json) => Reminder(
        kind: asString(json['kind']) ?? '',
        subject: asString(json['subject']),
        title: asString(json['title']),
        dueAt: asDate(json['due_at']),
        overdue: asBool(json['overdue']),
      );

  bool get isHerd => kind.startsWith('herd_') || kind == 'expected_calving';

  /// Dana do roka (negativno = kasni).
  int? daysUntil(DateTime now) => dueAt == null ? null : daysBetween(now, dueAt!);
}

/// In-app obavještenje (`GET /portal/notifications`).
class OwnerNotification {
  const OwnerNotification({required this.id, this.type, this.title, this.body, this.sampleId, this.readAt, this.createdAt});

  final String id;
  final String? type;
  final String? title;
  final String? body;
  final String? sampleId;
  final DateTime? readAt;
  final DateTime? createdAt;

  factory OwnerNotification.fromJson(Map<String, dynamic> json) {
    final Object? data = json['data'];
    return OwnerNotification(
      id: asString(json['id']) ?? '',
      type: asString(json['type']),
      title: asString(json['title']),
      body: asString(json['body']),
      sampleId: data is Map<String, dynamic> ? asString(data['sample_id']) : null,
      readAt: asDate(json['read_at']),
      createdAt: asDate(json['created_at']),
    );
  }

  bool get isRead => readAt != null;
}

/// Prijavljeni vlasnik (`/portal/auth/otp/verify` i `/portal/me`).
class OwnerProfile {
  const OwnerProfile({this.id, required this.name, this.preferredLanguage, this.practice});

  final String? id;
  final String name;
  final String? preferredLanguage;
  final String? practice;

  factory OwnerProfile.fromJson(Map<String, dynamic> json) => OwnerProfile(
        id: asString(json['id']),
        name: asString(json['name']) ?? '',
        preferredLanguage: asString(json['preferred_language']),
        practice: asString(json['practice']),
      );
}

/// Tip vlasnika određuje se iz PODATAKA (ima li gazdinstava / ljubimaca), ne iz posebnog polja:
/// backend ga ne vodi, a isti vlasnik može biti i jedno i drugo.
enum OwnerKind { pet, farmer, both, empty }

OwnerKind ownerKindFor({required int animalCount, required int farmCount}) {
  if (farmCount > 0 && animalCount > 0) return OwnerKind.both;
  if (farmCount > 0) return OwnerKind.farmer;
  if (animalCount > 0) return OwnerKind.pet;
  return OwnerKind.empty;
}
