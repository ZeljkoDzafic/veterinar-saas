import 'json_util.dart';

/// Aktivni lijek (`GET /portal/medications`).
class Medication {
  const Medication({
    required this.id,
    this.animal,
    required this.name,
    this.activeIngredient,
    this.dose,
    this.frequency,
    this.duration,
    this.instructions,
    this.startedAt,
    this.endedAt,
  });

  final String id;
  final String? animal;
  final String name;
  final String? activeIngredient;
  final String? dose;
  final String? frequency;
  final String? duration;
  final String? instructions;
  final DateTime? startedAt;
  final DateTime? endedAt;

  factory Medication.fromJson(Map<String, dynamic> json) => Medication(
        id: asString(json['id']) ?? '',
        animal: asString(json['animal']),
        name: asString(json['name']) ?? '',
        activeIngredient: asString(json['active_ingredient']),
        dose: asString(json['dose']),
        frequency: asString(json['frequency']),
        duration: asString(json['duration']),
        instructions: asString(json['instructions']),
        startedAt: asDate(json['started_at']),
        endedAt: asDate(json['ended_at']),
      );
}
