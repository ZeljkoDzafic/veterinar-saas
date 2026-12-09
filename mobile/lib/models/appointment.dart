class Appointment {
  final String id;
  final String practiceId;
  final String practiceName;
  final String animalId;
  final String animalName;
  final String species;
  final String serviceId;
  final String serviceName;
  final String serviceType; // consultation, vaccination, surgery, hospitalization, emergency, etc.
  final DateTime startsAt;
  final DateTime endsAt;
  final String status; // requested, confirmed, checked_in, in_progress, completed, cancelled, no_show
  final String? providerName;
  final String? roomName;
  final String? notes;
  final String source; // public_web, portal, staff
  final DateTime createdAt;

  Appointment({
    required this.id,
    required this.practiceId,
    required this.practiceName,
    required this.animalId,
    required this.animalName,
    required this.species,
    required this.serviceId,
    required this.serviceName,
    required this.serviceType,
    required this.startsAt,
    required this.endsAt,
    required this.status,
    this.providerName,
    this.roomName,
    this.notes,
    required this.source,
    required this.createdAt,
  });

  factory Appointment.fromJson(Map<String, dynamic> json) {
    return Appointment(
      id: json['id'] as String,
      practiceId: json['practice_id'] as String,
      practiceName: json['practice_name'] as String,
      animalId: json['animal_id'] as String,
      animalName: json['animal_name'] as String,
      species: json['species'] as String,
      serviceId: json['service_id'] as String,
      serviceName: json['service_name'] as String,
      serviceType: json['service_type'] as String,
      startsAt: DateTime.parse(json['starts_at'] as String),
      endsAt: DateTime.parse(json['ends_at'] as String),
      status: json['status'] as String,
      providerName: json['provider_name'] as String?,
      roomName: json['room_name'] as String?,
      notes: json['notes'] as String?,
      source: json['source'] as String? ?? 'unknown',
      createdAt: DateTime.parse(json['created_at'] as String),
    );
  }

  String get statusDisplay {
    const Map<String, String> names = {
      'requested': 'Na čekanju',
      'held': 'Na čekanju',
      'confirmed': 'Potvrđen',
      'checked_in': 'Prijavljen',
      'in_progress': 'U toku',
      'completed': 'Završen',
      'cancelled': 'Otkazan',
      'no_show': 'Nije došao',
    };
    return names[status] ?? status;
  }

  bool get isUpcoming => startsAt.isAfter(DateTime.now());
  bool get isPast => endsAt.isBefore(DateTime.now());
  bool get canCancel => ['requested', 'confirmed'].contains(status);
  bool get isActive => ['confirmed', 'checked_in', 'in_progress'].contains(status);
}