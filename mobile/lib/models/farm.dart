import 'json_util.dart';

/// Stado (grupa) unutar gazdinstva.
class Herd {
  const Herd({required this.id, required this.name, this.species, this.headCount});

  final String id;
  final String name;
  final String? species;
  final int? headCount;

  factory Herd.fromJson(Map<String, dynamic> json) => Herd(
        id: asString(json['id']) ?? '',
        name: asString(json['name']) ?? '',
        species: asString(json['species']),
        headCount: asInt(json['head_count']),
      );
}

/// Gazdinstvo vlasnika stočara (`GET /portal/farms`).
class Farm {
  const Farm({required this.id, required this.name, this.address, this.city, this.herds = const <Herd>[]});

  final String id;
  final String name;
  final String? address;
  final String? city;
  final List<Herd> herds;

  factory Farm.fromJson(Map<String, dynamic> json) => Farm(
        id: asString(json['id']) ?? '',
        name: asString(json['name']) ?? '',
        address: asString(json['address']),
        city: asString(json['city']),
        herds: asMapList(json['herds']).map(Herd.fromJson).toList(),
      );

  int get totalHeadCount => herds.fold<int>(0, (int sum, Herd h) => sum + (h.headCount ?? 0));
}

/// Grlo sa markicom (`GET /portal/farms/{id}/animals`).
class HerdAnimal {
  const HerdAnimal({
    required this.id,
    required this.earTag,
    this.secondaryId,
    this.species,
    this.herd,
    this.sex,
    this.birthDate,
    this.location,
    this.status,
  });

  final String id;
  final String earTag;
  final String? secondaryId;
  final String? species;
  final String? herd;
  final String? sex;
  final DateTime? birthDate;
  final String? location;
  final String? status;

  factory HerdAnimal.fromJson(Map<String, dynamic> json) => HerdAnimal(
        id: asString(json['id']) ?? '',
        earTag: asString(json['ear_tag']) ?? '',
        secondaryId: asString(json['secondary_id']),
        species: asString(json['species']),
        herd: asString(json['herd']),
        sex: asString(json['sex']),
        birthDate: asDate(json['birth_date']),
        location: asString(json['location']),
        status: asString(json['status']),
      );
}

/// Zdravstveni događaj stada: `vaccination`, `treatment`, `deworming`, `inspection`.
class HerdHealthEvent {
  const HerdHealthEvent({
    required this.id,
    required this.type,
    this.title,
    this.productName,
    this.herd,
    this.earTag,
    this.performedAt,
    this.performedBy,
    this.nextDueAt,
    this.report,
  });

  final String id;
  final String type;
  final String? title;
  final String? productName;
  final String? herd;
  final String? earTag;
  final DateTime? performedAt;
  final String? performedBy;
  final DateTime? nextDueAt;
  final String? report;

  factory HerdHealthEvent.fromJson(Map<String, dynamic> json) => HerdHealthEvent(
        id: asString(json['id']) ?? '',
        type: asString(json['type']) ?? '',
        title: asString(json['title']),
        productName: asString(json['product_name']),
        herd: asString(json['herd']),
        earTag: asString(json['ear_tag']),
        performedAt: asDate(json['performed_at']),
        performedBy: asString(json['performed_by']),
        nextDueAt: asDate(json['next_due_at']),
        report: asString(json['report']),
      );
}

/// Reprodukcija: `insemination`, `pregnancy_check`, `calving`, `abortion`.
class ReproductiveEvent {
  const ReproductiveEvent({
    required this.id,
    required this.type,
    this.earTag,
    this.eventDate,
    this.expectedCalvingDate,
    this.outcome,
    this.sireInfo,
    this.notes,
  });

  final String id;
  final String type;
  final String? earTag;
  final DateTime? eventDate;
  final DateTime? expectedCalvingDate;
  final String? outcome;
  final String? sireInfo;
  final String? notes;

  factory ReproductiveEvent.fromJson(Map<String, dynamic> json) => ReproductiveEvent(
        id: asString(json['id']) ?? '',
        type: asString(json['type']) ?? '',
        earTag: asString(json['ear_tag']),
        eventDate: asDate(json['event_date']),
        expectedCalvingDate: asDate(json['expected_calving_date']),
        outcome: asString(json['outcome']),
        sireInfo: asString(json['sire_info']),
        notes: asString(json['notes']),
      );
}
