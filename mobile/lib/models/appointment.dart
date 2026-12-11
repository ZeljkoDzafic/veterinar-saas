import 'json_util.dart';

/// Termin vlasnika (`GET /portal/appointments`).
class Appointment {
  const Appointment({
    required this.id,
    required this.status,
    this.startsAt,
    this.endsAt,
    this.service,
    this.animal,
    this.practitioner,
  });

  final String id;
  final String status;
  final DateTime? startsAt;
  final DateTime? endsAt;
  final String? service;
  final String? animal;
  final String? practitioner;

  factory Appointment.fromJson(Map<String, dynamic> json) => Appointment(
        id: asString(json['id']) ?? '',
        status: asString(json['status']) ?? 'requested',
        startsAt: asDate(json['starts_at']),
        endsAt: asDate(json['ends_at']),
        service: asString(json['service']),
        animal: asString(json['animal']),
        practitioner: asString(json['practitioner']),
      );

  /// Server dozvoljava otkazivanje samo za `requested`/`confirmed` i najkasnije N sati prije termina
  /// (config portal.appointments.cancel_min_hours, zadano 2); konačnu odluku donosi server (422).
  bool canCancel(DateTime now) =>
      (status == 'requested' || status == 'confirmed') && startsAt != null && startsAt!.isAfter(now);

  bool isUpcoming(DateTime now) => startsAt != null && startsAt!.isAfter(now) && status != 'cancelled';
}
