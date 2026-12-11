import 'json_util.dart';

/// Vakcinacija ljubimca (`GET /portal/vaccinations`).
class Vaccination {
  const Vaccination({
    required this.id,
    this.animal,
    this.vaccine,
    this.administeredAt,
    this.nextDueAt,
    this.isDue = false,
    this.isOverdue = false,
    this.certificateNumber,
    this.adverseReaction,
  });

  final String id;
  final String? animal;
  final String? vaccine;
  final DateTime? administeredAt;
  final DateTime? nextDueAt;
  final bool isDue;
  final bool isOverdue;
  final String? certificateNumber;
  final String? adverseReaction;

  factory Vaccination.fromJson(Map<String, dynamic> json) => Vaccination(
        id: asString(json['id']) ?? '',
        animal: asString(json['animal']),
        vaccine: asString(json['vaccine']),
        administeredAt: asDate(json['administered_at']),
        nextDueAt: asDate(json['next_due_at']),
        isDue: asBool(json['is_due']),
        isOverdue: asBool(json['is_overdue']),
        certificateNumber: asString(json['certificate_number']),
        adverseReaction: asString(json['adverse_reaction']),
      );
}

/// Dehelmintizacija (`GET /portal/dewormings`).
class Deworming {
  const Deworming({required this.id, this.animal, this.productName, this.administeredAt, this.nextDueAt});

  final String id;
  final String? animal;
  final String? productName;
  final DateTime? administeredAt;
  final DateTime? nextDueAt;

  factory Deworming.fromJson(Map<String, dynamic> json) => Deworming(
        id: asString(json['id']) ?? '',
        animal: asString(json['animal']),
        productName: asString(json['product_name']),
        administeredAt: asDate(json['administered_at']),
        nextDueAt: asDate(json['next_due_at']),
      );
}

/// Tačka historije težine (`GET /portal/animals/{id}/weights`).
class WeightEntry {
  const WeightEntry({required this.recordedAt, required this.weightKg});

  final DateTime? recordedAt;
  final double weightKg;

  /// Redovi bez težine se odbacuju (server ih ionako ne šalje).
  static WeightEntry? tryParse(Map<String, dynamic> json) {
    final double? w = asDouble(json['weight_kg']);
    return w == null ? null : WeightEntry(recordedAt: asDate(json['recorded_at']), weightKg: w);
  }
}
