import 'json_util.dart';

/// Ustanova iz javnog imenika (`GET /public/directory`). Sva polja osim `slug` i `name` su opciona.
class DirectoryProfile {
  const DirectoryProfile({
    required this.slug,
    required this.name,
    this.kind,
    this.city,
    this.canton,
    this.address,
    this.phone,
    this.email,
    this.website,
    this.workingHours,
    this.servesPets = false,
    this.servesLivestock = false,
    this.hasEmergency = false,
    this.openWeekends = false,
    this.fieldVisits = false,
    this.claimed = false,
  });

  final String slug;
  final String name;
  final String? kind;
  final String? city;
  final String? canton;
  final String? address;
  final String? phone;
  final String? email;
  final String? website;
  final String? workingHours;
  final bool servesPets;
  final bool servesLivestock;
  final bool hasEmergency;
  final bool openWeekends;
  final bool fieldVisits;
  final bool claimed;

  static DirectoryProfile? tryParse(Map<String, dynamic> json) {
    final String? slug = asString(json['slug']);
    final String? name = asString(json['name']);
    if (slug == null || name == null) return null;
    final Object? hours = json['working_hours'];
    return DirectoryProfile(
      slug: slug,
      name: name,
      kind: asString(json['kind']),
      city: asString(json['city']),
      canton: asString(json['canton']),
      address: asString(json['address']),
      phone: asString(json['phone']),
      email: asString(json['email']),
      website: asString(json['website']),
      workingHours: hours is String ? asString(hours) : null, // oblik nije zajamčen: nepoznato se ne prikazuje
      servesPets: asBool(json['serves_pets']),
      servesLivestock: asBool(json['serves_livestock']),
      hasEmergency: asBool(json['has_emergency']),
      openWeekends: asBool(json['open_weekends']),
      fieldVisits: asBool(json['field_visits']),
      claimed: asBool(json['claimed']),
    );
  }
}

class DirectoryPage {
  const DirectoryPage({required this.items, required this.currentPage, required this.lastPage});

  final List<DirectoryProfile> items;
  final int currentPage;
  final int lastPage;

  bool get hasMore => currentPage < lastPage;
}
