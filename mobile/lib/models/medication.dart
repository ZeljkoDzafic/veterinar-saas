class Medication {
  final String id;
  final String animalId;
  final String animalName;
  final String name;
  final String? activeIngredient;
  final String dosageText; // npr. "10mg/kg PO q12h"
  final String frequency; // npr. "q12h", "q24h", "SID", "BID"
  final String route; // PO, SC, IM, IV, TOP
  final DateTime startDate;
  final DateTime? endDate;
  final int? refillsRemaining;
  final String status; // active, completed, stopped
  final String prescribingVet;
  final String practiceName;
  final String? notes;

  Medication({
    required this.id,
    required this.animalId,
    required this.animalName,
    required this.name,
    this.activeIngredient,
    required this.dosageText,
    required this.frequency,
    required this.route,
    required this.startDate,
    this.endDate,
    this.refillsRemaining,
    required this.status,
    required this.prescribingVet,
    required this.practiceName,
    this.notes,
  });

  factory Medication.fromJson(Map<String, dynamic> json) {
    return Medication(
      id: json['id'] as String,
      animalId: json['animal_id'] as String,
      animalName: json['animal_name'] as String,
      name: json['name'] as String,
      activeIngredient: json['active_ingredient'] as String?,
      dosageText: json['dosage_text'] as String,
      frequency: json['frequency'] as String,
      route: json['route'] as String,
      startDate: DateTime.parse(json['start_date'] as String),
      endDate: json['end_date'] != null
          ? DateTime.parse(json['end_date'] as String)
          : null,
      refillsRemaining: json['refills_remaining'] as int?,
      status: json['status'] as String,
      prescribingVet: json['prescribing_vet'] as String,
      practiceName: json['practice_name'] as String,
      notes: json['notes'] as String?,
    );
  }

  bool get isActive => status == 'active' && (endDate == null || endDate!.isAfter(DateTime.now()));
  bool get needsRefill => refillsRemaining != null && refillsRemaining! <= 2 && refillsRemaining! > 0;
  bool get refillExpired => refillsRemaining != null && refillsRemaining! <= 0;

  String get statusDisplay {
    const Map<String, String> names = {
      'active': 'Aktivan',
      'completed': 'Završen',
      'stopped': 'Prekinut',
    };
    return names[status] ?? status;
  }

  String get routeDisplay {
    const Map<String, String> names = {
      'PO': 'Peroralno',
      'SC': 'Podkožno',
      'IM': 'Intramuskularno',
      'IV': 'Intravenozno',
      'TOP': 'Topikalno',
    };
    return names[route] ?? route;
  }

  String get frequencyDisplay {
    const Map<String, String> names = {
      'SID': '1× dnevno',
      'BID': '2× dnevno',
      'TID': '3× dnevno',
      'QID': '4× dnevno',
      'q24h': 'Na 24h',
      'q12h': 'Na 12h',
      'q8h': 'Na 8h',
      'q6h': 'Na 6h',
    };
    return names[frequency] ?? frequency;
  }
}