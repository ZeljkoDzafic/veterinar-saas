class Animal {
  final String id;
  final String name;
  final String species;
  final String? breed;
  final String sex; // male, female, neutered_male, spayed_female, unknown
  final DateTime? dateOfBirth;
  final String? microchip;
  final String? colorMarkings;
  final double? weightKg;
  final int? bodyConditionScore;
  final String? reproductiveStatus;
  final List<String> alerts;

  Animal({
    required this.id,
    required this.name,
    required this.species,
    this.breed,
    required this.sex,
    this.dateOfBirth,
    this.microchip,
    this.colorMarkings,
    this.weightKg,
    this.bodyConditionScore,
    this.reproductiveStatus,
    required this.alerts,
  });

  factory Animal.fromJson(Map<String, dynamic> json) {
    return Animal(
      id: json['id'] as String,
      name: json['name'] as String,
      species: json['species'] as String,
      breed: json['breed'] as String?,
      sex: json['sex'] as String,
      dateOfBirth: json['date_of_birth'] != null
          ? DateTime.parse(json['date_of_birth'] as String)
          : null,
      microchip: json['microchip'] as String?,
      colorMarkings: json['color_markings'] as String?,
      weightKg: json['weight_kg'] != null ? (json['weight_kg'] as num).toDouble() : null,
      bodyConditionScore: json['body_condition_score'] as int?,
      reproductiveStatus: json['reproductive_status'] as String?,
      alerts: (json['alerts'] as List<dynamic>?)
              ?.map((e) => e as String)
              .toList() ??
          [],
    );
  }

  int? get ageInMonths {
    if (dateOfBirth == null) return null;
    final now = DateTime.now();
    return (now.difference(dateOfBirth!).inDays / 30.44).floor();
  }

  String get ageDisplay {
    final months = ageInMonths;
    if (months == null) return 'Nepoznato';
    if (months < 12) return '$months mj.';
    final years = months ~/ 12;
    final remMonths = months % 12;
    return remMonths > 0 ? '$years god. $remMonths mj.' : '$years god.';
  }

  String get speciesDisplay {
    const Map<String, String> names = {
      'CANINE': 'Pas',
      'FELINE': 'Mačka',
      'EQUINE': 'Konj',
      'BOVINE': 'Govedo',
      'AVIAN': 'Ptica',
      'REPTILE': 'Gmaz',
      'SMALL_MAMMAL': 'Sitni sisavac',
      'EXOTIC': 'Ekskotična',
      'WILDLIFE': 'Divlja',
    };
    return names[species] ?? species;
  }

  String get sexDisplay {
    const Map<String, String> names = {
      'male': 'Mučjak',
      'female': 'Ženka',
      'neutered_male': 'Kastriran',
      'spayed_female': 'Sterilisana',
      'unknown': 'Nepoznato',
    };
    return names[sex] ?? sex;
  }
}