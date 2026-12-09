class Vaccination {
  final String id;
  final String animalId;
  final String animalName;
  final String vaccineName;
  final String manufacturer;
  final String batchNumber;
  final DateTime expiryDate;
  final String route; // SC, IM, IN, ORAL
  final String? site;
  final DateTime administeredAt;
  final DateTime? nextDueDate;
  final String? certificateToken;
  final String veterinarianName;
  final String practiceName;

  Vaccination({
    required this.id,
    required this.animalId,
    required this.animalName,
    required this.vaccineName,
    required this.manufacturer,
    required this.batchNumber,
    required this.expiryDate,
    required this.route,
    this.site,
    required this.administeredAt,
    this.nextDueDate,
    this.certificateToken,
    required this.veterinarianName,
    required this.practiceName,
  });

  factory Vaccination.fromJson(Map<String, dynamic> json) {
    return Vaccination(
      id: json['id'] as String,
      animalId: json['animal_id'] as String,
      animalName: json['animal_name'] as String,
      vaccineName: json['vaccine_name'] as String,
      manufacturer: json['manufacturer'] as String,
      batchNumber: json['batch_number'] as String,
      expiryDate: DateTime.parse(json['expiry_date'] as String),
      route: json['route'] as String,
      site: json['site'] as String?,
      administeredAt: DateTime.parse(json['administered_at'] as String),
      nextDueDate: json['next_due_date'] != null
          ? DateTime.parse(json['next_due_date'] as String)
          : null,
      certificateToken: json['certificate_token'] as String?,
      veterinarianName: json['veterinarian_name'] as String,
      practiceName: json['practice_name'] as String,
    );
  }

  String get status {
    if (nextDueDate == null) return 'completed';
    final now = DateTime.now();
    final due = nextDueDate!;
    final diff = due.difference(now).inDays;

    if (diff < 0) return 'overdue';
    if (diff <= 30) return 'due_soon';
    return 'upcoming';
  }

  String get statusDisplay {
    const Map<String, String> names = {
      'upcoming': 'Uskoro',
      'due_soon': 'Zakasnilo',
      'overdue': 'Prošao rok',
      'completed': 'U redu',
    };
    return names[status] ?? status;
  }

  String get routeDisplay {
    const Map<String, String> names = {
      'SC': 'Podkožno',
      'IM': 'U mišić',
      'IN': 'Intranasalno',
      'ORAL': 'Usno',
    };
    return names[route] ?? route;
  }
}