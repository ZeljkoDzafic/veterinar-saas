import 'json_util.dart';

/// Ljubimac vlasnika (`GET /portal/animals`). Vrsta i rasa stižu već lokalizovane sa servera.
class Animal {
  const Animal({
    required this.id,
    required this.name,
    this.species,
    this.breed,
    this.sex,
    this.age,
    this.microchip,
    this.passportNumber,
    this.weightKg,
    this.isSterilized = false,
    this.medicalAlerts = const <String>[],
  });

  final String id;
  final String name;
  final String? species;
  final String? breed;
  final String? sex;
  final String? age;
  final String? microchip;
  final String? passportNumber;
  final double? weightKg;
  final bool isSterilized;
  final List<String> medicalAlerts;

  factory Animal.fromJson(Map<String, dynamic> json) {
    final Object? alerts = json['medical_alerts'];
    return Animal(
      id: asString(json['id']) ?? '',
      name: asString(json['name']) ?? '',
      species: asString(json['species']),
      breed: asString(json['breed']),
      sex: asString(json['sex']),
      age: asString(json['age']),
      microchip: asString(json['microchip']),
      passportNumber: asString(json['passport_number']),
      weightKg: asDouble(json['weight_kg']),
      isSterilized: asBool(json['is_sterilized']),
      medicalAlerts: alerts is List<dynamic>
          ? alerts.map((Object? e) => asString(e)).whereType<String>().toList()
          : (asString(alerts) != null ? <String>[asString(alerts)!] : const <String>[]),
    );
  }

  /// Vrsta za siluetu: grubo prepoznavanje iz lokalizovanog naziva (bs/sr/hr/en).
  PetSilhouette get silhouette => silhouetteForSpecies(species);
}

enum PetSilhouette { dog, cat, cow, horse, other }

PetSilhouette silhouetteForSpecies(String? species) {
  final String s = (species ?? '').toLowerCase();
  if (s.contains('pas') || s.contains('dog') || s.contains('canin') || s.contains('pse')) return PetSilhouette.dog;
  if (s.contains('mac') || s.contains('mač') || s.contains('cat') || s.contains('felin')) return PetSilhouette.cat;
  if (s.contains('gov') || s.contains('krav') || s.contains('cattle') || s.contains('bovin') || s.contains('tele')) {
    return PetSilhouette.cow;
  }
  if (s.contains('konj') || s.contains('horse') || s.contains('equin')) return PetSilhouette.horse;
  return PetSilhouette.other;
}
