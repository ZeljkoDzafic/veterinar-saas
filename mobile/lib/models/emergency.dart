class EmergencyResponse {
  final String type; // 'duty_practice' | 'national_number'
  final EmergencyPractice? practice;
  final String? nationalNumber;
  final String message;
  final String disclaimer;

  EmergencyResponse({
    required this.type,
    this.practice,
    this.nationalNumber,
    required this.message,
    required this.disclaimer,
  });

  factory EmergencyResponse.fromJson(Map<String, dynamic> json) {
    return EmergencyResponse(
      type: json['type'] as String,
      practice: json['practice'] != null
          ? EmergencyPractice.fromJson(json['practice'] as Map<String, dynamic>)
          : null,
      nationalNumber: json['national_number'] as String?,
      message: json['message'] as String,
      disclaimer: json['disclaimer'] as String? ??
          'Ovo je informativni servis. U hitnim slučajevima zovite najbližu veterinarsku hitnu službu.',
    );
  }
}

class EmergencyPractice {
  final String id;
  final String name;
  final String address;
  final String phone;
  final double distanceKm;
  final EmergencyDutyShift dutyShift;

  EmergencyPractice({
    required this.id,
    required this.name,
    required this.address,
    required this.phone,
    required this.distanceKm,
    required this.dutyShift,
  });

  factory EmergencyPractice.fromJson(Map<String, dynamic> json) {
    return EmergencyPractice(
      id: json['id'] as String,
      name: json['name'] as String,
      address: json['address'] as String,
      phone: json['phone'] as String,
      distanceKm: (json['distance_km'] as num).toDouble(),
      dutyShift: EmergencyDutyShift.fromJson(json['duty_shift'] as Map<String, dynamic>),
    );
  }
}

class EmergencyDutyShift {
  final DateTime startsAt;
  final DateTime endsAt;

  EmergencyDutyShift({
    required this.startsAt,
    required this.endsAt,
  });

  factory EmergencyDutyShift.fromJson(Map<String, dynamic> json) {
    return EmergencyDutyShift(
      startsAt: DateTime.parse(json['starts_at'] as String),
      endsAt: DateTime.parse(json['ends_at'] as String),
    );
  }

  bool get isActiveNow {
    final now = DateTime.now().toUtc();
    return now.isAfter(startsAt) && now.isBefore(endsAt);
  }
}