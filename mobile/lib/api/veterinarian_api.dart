import 'dart:convert';

import 'package:flutter/material.dart' show DateTimeRange;
import 'package:http/http.dart' as http;

import '../config.dart';
import '../models/emergency.dart';
import '../models/practice_search_item.dart';
import '../models/animal.dart';
import '../models/appointment.dart';
import '../models/vaccination.dart';
import '../models/medication.dart';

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

  /// `GET /public/slots` — slobodni termini za JEDNU uslugu na JEDNOJ lokaciji.
  ///
  /// Oba parametra su po ugovoru obavezna, zato ovaj poziv ne moze posluziti kao "pretraga
  /// termina po gradu" — vlasnik prvo bira ordinaciju pa uslugu.
  /// Odgovor nosi ISKLJUCIVO agregiranu slobodu; nikad tudje rezervacije ni identitete.
  Future<List<DateTimeRange>> slots({
    required String locationId,
    required String serviceId,
    DateTime? from,
    DateTime? to,
  }) async {
    final Map<String, dynamic> json = await _getJson('/public/slots', <String, String>{
      'location_id': locationId,
      'service_id': serviceId,
      if (from != null) 'from': _date(from),
      if (to != null) 'to': _date(to),
    });

    return (json['data'] as List<dynamic>? ?? const <dynamic>[])
        .map((dynamic e) => e as Map<String, dynamic>)
        .map((Map<String, dynamic> row) {
          final DateTime? start = DateTime.tryParse(row['starts_at'] as String? ?? '');
          final DateTime? end = DateTime.tryParse(row['ends_at'] as String? ?? '');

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

  /// `GET /public/certificates/{token}` — verifikacija vakcinalnog certifikata (javno, bez prijave).
  Future<Map<String, dynamic>> verifyCertificate(String token) {
    return _getJson('/public/certificates/${Uri.encodeComponent(token)}', const <String, String>{});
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

/// Autentifikovani klijent za vlasnički portal API (Sanctum token).
class PortalApi {
  PortalApi({http.Client? client, String? baseUrl, required this.token})
      : _client = client ?? http.Client(),
        _baseUrl = baseUrl ?? apiBaseUrl;

  final http.Client _client;
  final String _baseUrl;
  final String token;

  /// `GET /portal/animals` — lista životinja vlasnika.
  Future<List<Animal>> getAnimals() async {
    final json = await _getJson('/portal/animals');
    return (json['data'] as List).map((e) => Animal.fromJson(e)).toList();
  }

  /// `GET /portal/animals/{id}` — zdravstvena kartica životinje.
  Future<Animal> getAnimal(String id) async {
    final json = await _getJson('/portal/animals/${Uri.encodeComponent(id)}');
    return Animal.fromJson(json['data']);
  }

  /// `GET /portal/appointments` — termini vlasnika.
  Future<List<Appointment>> getAppointments({String? status, DateTime? from, DateTime? to}) async {
    final query = <String, String>{};
    if (status != null) query['status'] = status;
    if (from != null) query['from'] = _date(from);
    if (to != null) query['to'] = _date(to);

    final json = await _getJson('/portal/appointments', query);
    return (json['data'] as List).map((e) => Appointment.fromJson(e)).toList();
  }

  /// `POST /portal/appointments/{id}/cancel` — otkazivanje termina.
  Future<void> cancelAppointment(String id, {String? reason}) async {
    await _postJson('/portal/appointments/$id/cancel', {'reason': reason ?? 'owner_portal'});
  }

  /// `GET /portal/appointments/{id}/ics` — ICS kalendar.
  Future<String> getAppointmentIcs(String id) async {
    final response = await _client
        .get(Uri.parse('$_baseUrl/portal/appointments/$id/ics'), headers: _authHeaders)
        .timeout(apiTimeout);
    if (response.statusCode != 200) throw PortalApiException(response.statusCode);
    return utf8.decode(response.bodyBytes);
  }

  /// `GET /portal/vaccinations` — vakcinacije.
  Future<List<Vaccination>> getVaccinations() async {
    final json = await _getJson('/portal/vaccinations');
    return (json['data'] as List).map((e) => Vaccination.fromJson(e)).toList();
  }

  /// `GET /portal/vaccinations/{id}/certificate` — certifikat (PDF/JSON).
  Future<Map<String, dynamic>> getCertificate(String vaccinationId) async {
    final json = await _getJson('/portal/vaccinations/$vaccinationId/certificate');
    return json['data'];
  }

  /// `GET /portal/medications` — aktivni lijekovi.
  Future<List<Medication>> getMedications() async {
    final json = await _getJson('/portal/medications');
    return (json['data'] as List).map((e) => Medication.fromJson(e)).toList();
  }

  /// `POST /portal/medications/{id}/refill` — zahtjev za refill.
  Future<void> requestRefill(String medicationId) async {
    await _postJson('/portal/medications/$medicationId/refill', {});
  }

  /// `GET /portal/consents` — saglasnosti.
  Future<List<Map<String, dynamic>>> getConsents() async {
    final json = await _getJson('/portal/consents');
    return List<Map<String, dynamic>>.from(json['data']);
  }

  /// `POST /portal/animals/{id}/shares` — dijeljenje kartona jedne životinje sa DRUGOM ambulantom iz
  /// javnog direktorijuma (kategorije, svrha, rok najviše 365 dana). Opšti `POST /portal/consents`
  /// više ne postoji.
  Future<void> shareRecord(
    String animalId, {
    required int recipientOrganizationId,
    required List<String> categories,
    required String purpose,
    int? days,
  }) async {
    await _postJson('/portal/animals/${Uri.encodeComponent(animalId)}/shares', {
      'recipient_organization_id': recipientOrganizationId,
      'categories': categories,
      'purpose': purpose,
      if (days != null) 'days': days,
    });
  }

  /// `GET /portal/marketing-consents` — pristanci po namjeni sa verzijom teksta.
  Future<List<Map<String, dynamic>>> getMarketingConsents() async {
    final json = await _getJson('/portal/marketing-consents');
    return List<Map<String, dynamic>>.from(json['data']);
  }

  /// `POST /portal/marketing-consents/{purpose}` — pristanak uz verziju teksta koja je prikazana.
  Future<void> grantMarketingConsent(String purpose, String noticeVersion) async {
    await _postJson('/portal/marketing-consents/${Uri.encodeComponent(purpose)}', {'notice_version': noticeVersion});
  }

  /// `POST /portal/marketing-consents/{purpose}/revoke` — opoziv.
  Future<void> revokeMarketingConsent(String purpose) async {
    await _postJson('/portal/marketing-consents/${Uri.encodeComponent(purpose)}/revoke', {});
  }

  /// `POST /portal/consents/{id}/revoke` — opoziv dijeljenja kartona.
  Future<void> revokeConsent(String id, {String reason = 'owner_portal'}) async {
    await _postJson(
      '/portal/consents/${Uri.encodeComponent(id)}/revoke',
      {'reason': reason},
    );
  }

  /// `GET /portal/export` — export podataka (GDPR).
  Future<Map<String, dynamic>> exportData() async {
    final json = await _getJson('/portal/export');
    return json['data'];
  }

  Map<String, String> get _authHeaders => {
        'Accept': 'application/json',
        'Authorization': 'Bearer $token',
      };

  Future<Map<String, dynamic>> _getJson(String path, [Map<String, String> query = const {}]) async {
    final uri = Uri.parse('$_baseUrl$path').replace(queryParameters: query.isEmpty ? null : query);
    final response = await _client.get(uri, headers: _authHeaders).timeout(apiTimeout);
    if (response.statusCode != 200) throw PortalApiException(response.statusCode);
    return jsonDecode(utf8.decode(response.bodyBytes)) as Map<String, dynamic>;
  }

  Future<void> _postJson(String path, Map<String, dynamic> body) async {
    final uri = Uri.parse('$_baseUrl$path');
    final response = await _client
        .post(uri, headers: {..._authHeaders, 'Content-Type': 'application/json'}, body: jsonEncode(body))
        .timeout(apiTimeout);
    if (response.statusCode != 200 && response.statusCode != 201) {
      throw PortalApiException(response.statusCode);
    }
  }

  static String _date(DateTime value) =>
      '${value.year.toString().padLeft(4, '0')}-${value.month.toString().padLeft(2, '0')}-${value.day.toString().padLeft(2, '0')}';
}

class VeterinarianApiException implements Exception {
  const VeterinarianApiException(this.statusCode);

  final int statusCode;

  @override
  String toString() => 'Veterinarian API greška (HTTP $statusCode)';
}

class PortalApiException implements Exception {
  const PortalApiException(this.statusCode);

  final int statusCode;

  @override
  String toString() => 'Portal API greška (HTTP $statusCode)';
}
