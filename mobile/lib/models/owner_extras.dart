import 'json_util.dart';

/// Omiljena ambulanta ili veterinar (`GET /portal/favorites`). `type` je `practice` ili `practitioner`.
class Favorite {
  const Favorite({required this.id, required this.type, this.practiceName, this.practiceSlug, this.city, this.phone, this.practitionerName, this.practitionerTitle});

  final String id;
  final String type;
  final String? practiceName;
  final String? practiceSlug;
  final String? city;
  final String? phone;
  final String? practitionerName;
  final String? practitionerTitle;

  bool get isPractitioner => type == 'practitioner';

  factory Favorite.fromJson(Map<String, dynamic> json) {
    final Object? practice = json['practice'];
    final Object? vet = json['practitioner'];
    final Map<String, dynamic> p = practice is Map<String, dynamic> ? practice : const <String, dynamic>{};
    final Map<String, dynamic> v = vet is Map<String, dynamic> ? vet : const <String, dynamic>{};
    final String? declared = asString(json['type']);
    return Favorite(
      id: asString(json['id']) ?? '',
      type: declared ?? (v.isEmpty ? 'practice' : 'practitioner'),
      practiceName: asString(p['name']),
      practiceSlug: asString(p['slug']),
      city: asString(p['city']),
      phone: asString(p['phone']),
      practitionerName: asString(v['name']),
      practitionerTitle: asString(v['title']),
    );
  }
}

/// Prijava izgubljenog ljubimca (`/portal/lost-pets`). `status`: `active`, `found`, `closed`.
class LostPetReport {
  const LostPetReport({
    required this.id,
    required this.status,
    this.publicId,
    this.animalId,
    this.animalName,
    this.lastSeenArea,
    this.lastSeenAt,
    this.description,
    this.showAnimalName = false,
    this.createdAt,
    this.resolvedAt,
  });

  final String id;
  final String status;
  final String? publicId;
  final String? animalId;
  final String? animalName;
  final String? lastSeenArea;
  final DateTime? lastSeenAt;
  final String? description;
  final bool showAnimalName;
  final DateTime? createdAt;
  final DateTime? resolvedAt;

  bool get isActive => status == 'active';

  factory LostPetReport.fromJson(Map<String, dynamic> json) {
    final Object? animal = json['animal'];
    final Map<String, dynamic> a = animal is Map<String, dynamic> ? animal : const <String, dynamic>{};
    return LostPetReport(
      id: asString(json['id']) ?? '',
      status: asString(json['status']) ?? 'active',
      publicId: asString(json['public_id']),
      animalId: asString(a['id']),
      animalName: asString(a['name']),
      lastSeenArea: asString(json['last_seen_area']),
      lastSeenAt: asDate(json['last_seen_at']),
      description: asString(json['description']),
      showAnimalName: asBool(json['show_animal_name']),
      createdAt: asDate(json['created_at']),
      resolvedAt: asDate(json['resolved_at']),
    );
  }
}

/// QR profil ljubimca (`/portal/animals/{id}/public-profile`). Dok `enabled` nije `true`, `url` je `null`.
class PetPublicProfile {
  const PetPublicProfile({this.enabled = false, this.showName = false, this.showMicrochip = false, this.url, this.rotatedAt});

  final bool enabled;
  final bool showName;
  final bool showMicrochip;
  final String? url;
  final DateTime? rotatedAt;

  factory PetPublicProfile.fromJson(Map<String, dynamic> json) => PetPublicProfile(
        enabled: asBool(json['enabled']),
        showName: asBool(json['show_name']),
        showMicrochip: asBool(json['show_microchip']),
        url: asString(json['url']),
        rotatedAt: asDate(json['rotated_at']),
      );
}

/// Promo baner ambulante (`GET /portal/banners`). Server vraća samo https adrese; klijent to ipak provjerava.
class PromoBanner {
  const PromoBanner({required this.id, required this.title, this.body, this.imageUrl, this.linkUrl, this.serviceId});

  final String id;
  final String title;
  final String? body;
  final String? imageUrl;
  final String? linkUrl;
  final String? serviceId;

  factory PromoBanner.fromJson(Map<String, dynamic> json) => PromoBanner(
        id: asString(json['id']) ?? '',
        title: asString(json['title']) ?? '',
        body: asString(json['body']),
        imageUrl: _https(asString(json['image_url'])),
        linkUrl: _https(asString(json['link_url'])),
        serviceId: asString(json['service_id']),
      );

  static String? _https(String? url) => url != null && url.toLowerCase().startsWith('https://') ? url : null;
}

/// Usluga koja se može zakazati (`GET /portal/booking/services`).
class BookableService {
  const BookableService({required this.id, required this.name, this.description, this.durationMinutes, this.bookingMode});

  final String id;
  final String name;
  final String? description;
  final int? durationMinutes;

  /// `direct` (potvrda odmah) ili `indirect` (ambulanta potvrđuje).
  final String? bookingMode;

  factory BookableService.fromJson(Map<String, dynamic> json) => BookableService(
        id: asString(json['id']) ?? '',
        name: asString(json['name']) ?? '',
        description: asString(json['description']),
        durationMinutes: asInt(json['duration_minutes']),
        bookingMode: asString(json['booking_mode']),
      );
}

/// Veterinar kod kojeg se može zakazati (`GET /portal/booking/practitioners`).
class BookablePractitioner {
  const BookablePractitioner({required this.id, required this.name, this.title});

  final String id;
  final String name;
  final String? title;

  factory BookablePractitioner.fromJson(Map<String, dynamic> json) =>
      BookablePractitioner(id: asString(json['id']) ?? '', name: asString(json['name']) ?? '', title: asString(json['title']));
}

/// Slobodan termin (`GET /portal/booking/slots`).
class BookingSlot {
  const BookingSlot({required this.startsAt, this.endsAt, this.practitionerId, this.practitionerName});

  /// Tačan niz koji je server poslao: vraća se nepromijenjen u `POST /portal/appointments`.
  final String startsAt;
  final DateTime? endsAt;
  final String? practitionerId;
  final String? practitionerName;

  DateTime? get start => DateTime.tryParse(startsAt);

  static BookingSlot? tryParse(Map<String, dynamic> json) {
    final String? s = asString(json['starts_at']);
    if (s == null || DateTime.tryParse(s) == null) return null;
    return BookingSlot(
      startsAt: s,
      endsAt: asDate(json['ends_at']),
      practitionerId: asString(json['practitioner_id']),
      practitionerName: asString(json['practitioner_name']),
    );
  }
}
