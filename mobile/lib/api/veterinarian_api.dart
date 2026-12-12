import 'dart:convert';

import 'package:flutter/material.dart' show DateTimeRange;
import 'package:http/http.dart' as http;

import '../config.dart';
import '../models/directory_profile.dart';
import '../models/emergency.dart';
import '../models/json_util.dart';
import '../models/practice_search_item.dart';

/// Tanki klijent za javni Veterinar-SAAS API (`/public/*`) — neautentikovan po dizajnu
/// (openapi.yaml `security: []`), pa nema token menadžmenta.
///
/// PRIVATNOST: lat/lng vlasnika idu u TIJELO (POST) jednog zahtjeva, nikad u URL (A-12: query
/// string završava u proxy/access logovima, a server ga odbija sa 422), i NIGDJE se ne čuvaju
/// ni ne loguju (isto pravilo kao backend, ADR-0009) — zato ovaj klijent nema nikakav logging sloj.
class VeterinarianApi {
  VeterinarianApi({http.Client? client, String? baseUrl})
      : _client = client ?? http.Client(),
        _baseUrl = baseUrl ?? publicApiBaseUrl;

  final http.Client _client;
  final String _baseUrl;

  /// `GET /public/practices` (bez koordinata) ili `POST /public/practices/search` (sa koordinatama) — pretraga po gradu i/ili koordinatama, vrsti životinje, usluzi.
  Future<List<PracticeSearchItem>> searchPractices({
    String? city,
    double? lat,
    double? lng,
    int radiusKm = 25,
    String? species,
    String? service,
    String? language,
    bool? openNow,
    bool? emergency,
    int page = 1,
    int perPage = 20,
  }) async {
    final bool hasCoordinates = lat != null && lng != null;
    final Map<String, String> filters = <String, String>{
      if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
      'radius_km': radiusKm.toString(),
      if (species != null && species.isNotEmpty) 'species': species,
      if (service != null && service.isNotEmpty) 'service': service,
      if (language != null && language.isNotEmpty) 'language': language,
      if (openNow != null) 'open_now': openNow.toString(),
      if (emergency != null) 'emergency': emergency.toString(),
      'page': page.toString(),
      'per_page': perPage.toString(),
    };

    final Map<String, dynamic> json = hasCoordinates
        ? await _postJson('/public/practices/search', <String, dynamic>{
            ...filters,
            'lat': lat,
            'lng': lng,
          })
        : await _getJson('/public/practices', filters);

    return (json['items'] as List<dynamic>? ?? const <dynamic>[])
        .map((dynamic e) => PracticeSearchItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  /// `GET /public/practices/{slug}` — puni javni profil.
  Future<Map<String, dynamic>> practiceProfile(String slug) {
    return _getJson('/public/practices/${Uri.encodeComponent(slug)}', const <String, String>{});
  }

  /// `GET /public/{slug}/booking/slots` — slobodni termini jedne usluge u jednoj ordinaciji.
  /// Odgovor nosi ISKLJUCIVO agregiranu slobodu; nikad tudje rezervacije ni identitete.
  Future<List<DateTimeRange>> slots({
    required String practiceSlug,
    required String serviceId,
    required DateTime from,
    DateTime? to,
  }) async {
    final Map<String, dynamic> json = await _getJson('/public/${Uri.encodeComponent(practiceSlug)}/booking/slots', <String, String>{
      'service_id': serviceId,
      'date_from': _date(from),
      if (to != null) 'date_to': _date(to),
    });

    return (json['data'] as List<dynamic>? ?? const <dynamic>[])
        .map((dynamic e) => e as Map<String, dynamic>)
        .map((Map<String, dynamic> row) {
          final DateTime? start = DateTime.tryParse(row['starts_at'] as String? ?? row['start'] as String? ?? '');
          final DateTime? end = DateTime.tryParse(row['ends_at'] as String? ?? row['end'] as String? ?? '');

          return start == null || end == null ? null : DateTimeRange(start: start, end: end);
        })
        .whereType<DateTimeRange>()
        .toList();
  }

  /// `POST /public/emergency/nearby` (koordinate u tijelu) — po ugovoru NIKAD prazan odgovor (bar javni broj hitne).
  Future<EmergencyResponse> emergencyNearby({String? city, double? lat, double? lng, String? species}) async {
    if (lat == null || lng == null) {
      return EmergencyResponse(
        type: 'national_number',
        nationalNumber: null,
        message: 'Lokacija nije dostupna. Pozovite hitni broj za svoju zemlju.',
        disclaimer: 'U hitnom slučaju odmah pozovite veterinarsku službu.',
      );
    }

    final Map<String, dynamic> json = await _postJson('/public/emergency/nearby', <String, dynamic>{
      'lat': lat,
      'lng': lng,
      if (species != null && species.isNotEmpty) 'species': species,
    });

    final Object? data = json['data'];
    if (data is Map<String, dynamic>) {
      return EmergencyResponse.fromJson(data);
    }

    if (data is List<dynamic>) {
      for (final Object? item in data) {
        if (item is Map<String, dynamic> && item['has_duty_shift'] == true) {
          return EmergencyResponse(
            type: 'duty_practice',
            practice: EmergencyPractice.fromRoutingJson(item),
            message: 'Pronađena je dežurna veterinarska ordinacija.',
            disclaimer: 'Pozovite ordinaciju i potvrdite prijem prije polaska.',
          );
        }
      }

      return EmergencyResponse(
        type: 'national_number',
        nationalNumber: null,
        message: 'Nema potvrđene dežurne ordinacije u blizini.',
        disclaimer: 'Pozovite hitni broj za svoju zemlju ili najbližu veterinarsku službu.',
      );
    }

    throw const VeterinarianApiException(502);
  }

  /// `GET /public/directory` — imenik ustanova u BiH (bez koordinata posjetioca).
  Future<DirectoryPage> directory({String? query, String? kind, String? animals, bool emergency = false, bool weekend = false, int page = 1}) async {
    final Map<String, dynamic> json = await _getJson('/public/directory', <String, String>{
      if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
      if (kind != null) 'kind': kind,
      if (animals != null) 'animals': animals,
      if (emergency) 'emergency': '1',
      if (weekend) 'weekend': '1',
      'page': page.toString(),
    });
    final Object? meta = json['meta'];
    final Map<String, dynamic> m = meta is Map<String, dynamic> ? meta : const <String, dynamic>{};
    return DirectoryPage(
      items: dataList(json).map(DirectoryProfile.tryParse).whereType<DirectoryProfile>().toList(),
      currentPage: asInt(m['current_page']) ?? page,
      lastPage: asInt(m['last_page']) ?? page,
    );
  }

  /// `GET /public/practices?city=` — ambulante na platformi (naziv, grad, `slug`) za izbor pri prijavi.
  Future<List<PracticeChoice>> practiceChoices({String? city}) async {
    final Map<String, dynamic> json = await _getJson('/public/practices', <String, String>{
      if (city != null && city.trim().isNotEmpty) 'city': city.trim(),
      'per_page': '30',
    });
    return dataList(json).map(PracticeChoice.tryParse).whereType<PracticeChoice>().toList();
  }

  /// `GET /public/triage/red-flags` — lista crvenih zastavica (informativno).
  Future<Map<String, dynamic>> redFlags() {
    return _getJson('/public/triage/red-flags', const <String, String>{});
  }

  static String _date(DateTime value) =>
      '${value.year.toString().padLeft(4, '0')}-${value.month.toString().padLeft(2, '0')}-${value.day.toString().padLeft(2, '0')}';

  /// POST sa JSON tijelom: koristi se kad zahtjev nosi koordinate (nikad u URL-u).
  Future<Map<String, dynamic>> _postJson(String path, Map<String, dynamic> body) async {
    final http.Response response = await _client
        .post(
          Uri.parse('$_baseUrl$path'),
          headers: const <String, String>{'Accept': 'application/json', 'Content-Type': 'application/json'},
          body: jsonEncode(body),
        )
        .timeout(apiTimeout);

    if (response.statusCode != 200) {
      throw VeterinarianApiException(response.statusCode);
    }

    return jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> _getJson(String path, Map<String, String> query) async {
    final Uri uri = Uri.parse('$_baseUrl$path').replace(queryParameters: query.isEmpty ? null : query);

    final http.Response response = await _client
        .get(uri, headers: const <String, String>{'Accept': 'application/json'})
        .timeout(apiTimeout);

    if (response.statusCode != 200) {
      throw VeterinarianApiException(response.statusCode);
    }

    return jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
  }
}

class VeterinarianApiException implements Exception {
  const VeterinarianApiException(this.statusCode);

  final int statusCode;

  @override
  String toString() => 'Veterinarian API greška (HTTP $statusCode)';
}

/// Ambulanta za izbor pri prijavi: `slug` ide u `practice` polje OTP zahtjeva.
class PracticeChoice {
  const PracticeChoice({required this.slug, required this.name, this.city});

  final String slug;
  final String name;
  final String? city;

  static PracticeChoice? tryParse(Map<String, dynamic> json) {
    final String? slug = asString(json['slug']);
    final String? name = asString(json['name']);
    return slug == null || name == null ? null : PracticeChoice(slug: slug, name: name, city: asString(json['city']));
  }
}
