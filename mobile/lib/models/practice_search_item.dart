class PracticeSearchItem {
  final String id;
  final String slug;
  final String name;
  final String address;
  final String city;
  final double distanceKm;
  final String phone;
  final bool openNow;
  final bool emergencyAvailable;
  final DateTime? nextAvailableSlot;
  final List<String> species;
  final List<String> languages;
  final double? rating;
  final int reviewCount;
  final bool sponsored;

  PracticeSearchItem({
    required this.id,
    required this.slug,
    required this.name,
    required this.address,
    required this.city,
    required this.distanceKm,
    required this.phone,
    required this.openNow,
    required this.emergencyAvailable,
    this.nextAvailableSlot,
    required this.species,
    required this.languages,
    this.rating,
    required this.reviewCount,
    required this.sponsored,
  });

  factory PracticeSearchItem.fromJson(Map<String, dynamic> json) {
    return PracticeSearchItem(
      id: json['id'] as String,
      slug: json['slug'] as String,
      name: json['name'] as String,
      address: json['address'] as String,
      city: json['city'] as String,
      distanceKm: (json['distance_km'] as num).toDouble(),
      phone: json['phone'] as String,
      openNow: json['open_now'] as bool,
      emergencyAvailable: json['emergency_available'] as bool,
      nextAvailableSlot: json['next_available_slot'] != null
          ? DateTime.parse(json['next_available_slot'] as String)
          : null,
      species: (json['species'] as List<dynamic>?)
              ?.map((e) => e as String)
              .toList() ??
          [],
      languages: (json['languages'] as List<dynamic>?)
              ?.map((e) => e as String)
              .toList() ??
          [],
      rating: json['rating'] != null ? (json['rating'] as num).toDouble() : null,
      reviewCount: json['review_count'] as int? ?? 0,
      sponsored: json['sponsored'] as bool? ?? false,
    );
  }
}