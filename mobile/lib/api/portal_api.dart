import 'dart:convert';
import 'dart:typed_data';

import 'package:http/http.dart' as http;

import '../config.dart';
import '../models/animal.dart';
import '../models/appointment.dart';
import '../models/farm.dart';
import '../models/json_util.dart';
import '../models/lab_sample.dart';
import '../models/medication.dart';
import '../models/owner_document.dart';
import '../models/owner_feed.dart';
import '../models/vaccination.dart';
import '../models/withdrawal.dart';

class PortalApiException implements Exception {
  const PortalApiException(this.statusCode, {this.code, this.message});

  final int statusCode;

  /// Mašinski kod iz tijela odgovora (npr. `push_disabled`), ako ga server šalje.
  final String? code;

  /// Poruka servera (npr. zašto se termin više ne može otkazati). Ne sadrži tajne.
  final String? message;

  bool get isUnauthorized => statusCode == 401;
  bool get isNotFound => statusCode == 404;

  @override
  String toString() => 'Portal API greška (HTTP $statusCode)';
}

/// Rezultat prijave: token + podaci vlasnika.
class PortalLogin {
  const PortalLogin({required this.token, required this.owner});

  final String token;
  final OwnerProfile owner;
}

/// Prijava jednokratnim kodom — jedine rute koje NE traže token.
class PortalAuthApi {
  PortalAuthApi({http.Client? client, String? baseUrl})
      : _client = client ?? http.Client(),
        _baseUrl = baseUrl ?? apiBaseUrl;

  final http.Client _client;
  final String _baseUrl;

  /// `POST /portal/auth/otp/send` — odgovor je isti za svaki broj (server ne otkriva postoji li račun).
  Future<void> sendOtp(String phone, {String? practice}) async {
    final http.Response r = await _post('/portal/auth/otp/send', <String, dynamic>{
      'phone': phone,
      if (practice != null && practice.trim().isNotEmpty) 'practice': practice.trim(),
    });
    _ensure(r, const <int>[200]);
  }

  /// `POST /portal/auth/otp/verify` — 401 za nevažeći ili istekao kod.
  Future<PortalLogin> verifyOtp(String phone, String otp, {String? practice}) async {
    final http.Response r = await _post('/portal/auth/otp/verify', <String, dynamic>{
      'phone': phone,
      'otp': otp,
      if (practice != null && practice.trim().isNotEmpty) 'practice': practice.trim(),
    });
    _ensure(r, const <int>[200]);
    final Map<String, dynamic> data = (jsonDecode(utf8.decode(r.bodyBytes)) as Map<String, dynamic>)['data'] as Map<String, dynamic>;
    final String? token = asString(data['token']);
    if (token == null) throw const PortalApiException(502);
    return PortalLogin(token: token, owner: OwnerProfile.fromJson((data['owner'] as Map<String, dynamic>?) ?? const <String, dynamic>{}));
  }

  Future<http.Response> _post(String path, Map<String, dynamic> body) {
    return _client
        .post(
          Uri.parse('$_baseUrl$path'),
          headers: const <String, String>{'Accept': 'application/json', 'Content-Type': 'application/json'},
          body: jsonEncode(body),
        )
        .timeout(apiTimeout);
  }
}

/// Autentifikovani klijent za vlasnički portal API (Sanctum token, `Authorization: Bearer`).
/// Nema logging sloja: odgovori nose zdravstvene podatke. Svaka greška je [PortalApiException];
/// 401 znači istekao/opozvan token (sesija se tada čisti).
class PortalApi {
  PortalApi({http.Client? client, String? baseUrl, required this.token})
      : _client = client ?? http.Client(),
        _baseUrl = baseUrl ?? apiBaseUrl;

  final http.Client _client;
  final String _baseUrl;
  final String token;

  // --- Račun -----------------------------------------------------------------------------------

  /// `GET /portal/me`.
  Future<OwnerProfile> me() async {
    final Map<String, dynamic> json = await _getJson('/portal/me');
    final Object? data = json['data'];
    final Object? owner = data is Map<String, dynamic> ? data['owner'] : null;
    return OwnerProfile.fromJson(owner is Map<String, dynamic> ? owner : const <String, dynamic>{});
  }

  /// `POST /portal/auth/logout` — opoziva tekući token.
  Future<void> logout() => _send('POST', '/portal/auth/logout', body: const <String, dynamic>{});

  // --- Ljubimci --------------------------------------------------------------------------------

  /// `GET /portal/animals`.
  Future<List<Animal>> getAnimals() async => dataList(await _getJson('/portal/animals')).map(Animal.fromJson).toList();

  /// `GET /portal/animals/{id}/weights` — od najnovije ka najstarijoj.
  Future<List<WeightEntry>> getWeights(String animalId) async {
    final Map<String, dynamic> json = await _getJson('/portal/animals/${Uri.encodeComponent(animalId)}/weights');
    return dataList(json).map(WeightEntry.tryParse).whereType<WeightEntry>().toList();
  }

  /// `GET /portal/vaccinations`.
  Future<List<Vaccination>> getVaccinations() async =>
      dataList(await _getJson('/portal/vaccinations')).map(Vaccination.fromJson).toList();

  /// `GET /portal/dewormings`.
  Future<List<Deworming>> getDewormings() async =>
      dataList(await _getJson('/portal/dewormings')).map(Deworming.fromJson).toList();

  /// `GET /portal/medications` — aktivni lijekovi.
  Future<List<Medication>> getMedications() async =>
      dataList(await _getJson('/portal/medications')).map(Medication.fromJson).toList();

  // --- Termini ---------------------------------------------------------------------------------

  /// `GET /portal/appointments` (od najnovijeg).
  Future<List<Appointment>> getAppointments({String? status, DateTime? from, DateTime? to}) async {
    final Map<String, String> query = <String, String>{
      if (status != null) 'status': status,
      if (from != null) 'from': _date(from),
      if (to != null) 'to': _date(to),
    };
    return dataList(await _getJson('/portal/appointments', query)).map(Appointment.fromJson).toList();
  }

  /// `POST /portal/appointments/{id}/cancel`. 422 = termin se više ne može otkazati (poruka servera u
  /// [PortalApiException.message]).
  Future<void> cancelAppointment(String id, {String? reason}) =>
      _send('POST', '/portal/appointments/${Uri.encodeComponent(id)}/cancel', body: <String, dynamic>{'reason': reason ?? 'owner_portal'});

  /// `GET /portal/appointments/{id}/ics` — tekst kalendara (text/calendar).
  Future<String> getAppointmentIcs(String id) async {
    final http.Response r = await _raw('GET', '/portal/appointments/${Uri.encodeComponent(id)}/ics');
    return utf8.decode(r.bodyBytes);
  }

  // --- Dokumenti -------------------------------------------------------------------------------

  /// `GET /portal/documents`.
  Future<List<OwnerDocument>> getDocuments() async =>
      dataList(await _getJson('/portal/documents')).map(OwnerDocument.fromJson).toList();

  /// `GET /portal/documents/{id}/download` — bajtovi fajla (PDF nalaz, potvrda...).
  Future<Uint8List> downloadDocument(String id) async {
    final http.Response r = await _raw('GET', '/portal/documents/${Uri.encodeComponent(id)}/download');
    return r.bodyBytes;
  }

  // --- Gazdinstva i karence --------------------------------------------------------------------

  /// `GET /portal/farms`.
  Future<List<Farm>> getFarms() async => dataList(await _getJson('/portal/farms')).map(Farm.fromJson).toList();

  /// `GET /portal/farms/{id}/animals` (opciono samo jedno stado).
  Future<List<HerdAnimal>> getFarmAnimals(String farmId, {String? herdId}) async {
    final Map<String, dynamic> json = await _getJson(
      '/portal/farms/${Uri.encodeComponent(farmId)}/animals',
      <String, String>{if (herdId != null) 'herd_id': herdId},
    );
    return dataList(json).map(HerdAnimal.fromJson).toList();
  }

  /// `GET /portal/farms/{id}/health-events`.
  Future<List<HerdHealthEvent>> getHealthEvents(String farmId, {String? type}) async {
    final Map<String, dynamic> json = await _getJson(
      '/portal/farms/${Uri.encodeComponent(farmId)}/health-events',
      <String, String>{if (type != null) 'type': type},
    );
    return dataList(json).map(HerdHealthEvent.fromJson).toList();
  }

  /// `GET /portal/farms/{id}/reproductive-events`.
  Future<List<ReproductiveEvent>> getReproductiveEvents(String farmId) async =>
      dataList(await _getJson('/portal/farms/${Uri.encodeComponent(farmId)}/reproductive-events')).map(ReproductiveEvent.fromJson).toList();

  /// `GET /portal/withdrawals` — karence; `activeOnly` šalje `active=1`. Odgovor nosi napomenu
  /// "pomoć, ne pravni savjet".
  Future<WithdrawalList> getWithdrawals({bool activeOnly = false}) async =>
      WithdrawalList.fromJson(await _getJson('/portal/withdrawals', <String, String>{if (activeOnly) 'active': '1'}));

  // --- Uzorci ----------------------------------------------------------------------------------

  /// `GET /portal/samples` — samo uzorci koje je veterinar oslobodio vlasniku.
  Future<List<LabSample>> getSamples({String? status}) async =>
      dataList(await _getJson('/portal/samples', <String, String>{if (status != null) 'status': status}))
          .map(LabSample.fromJson)
          .toList();

  /// `GET /portal/samples/{id}` — detalj sa rezultatima (samo kad je `completed`).
  Future<LabSample> getSample(String id) async {
    final Map<String, dynamic> json = await _getJson('/portal/samples/${Uri.encodeComponent(id)}');
    return LabSample.fromJson((json['data'] as Map<String, dynamic>?) ?? const <String, dynamic>{});
  }

  // --- Podsjetnici i obavještenja --------------------------------------------------------------

  /// `GET /portal/reminders?days=` (server ograničava 1..365).
  Future<List<Reminder>> getReminders({int days = 60}) async =>
      dataList(await _getJson('/portal/reminders', <String, String>{'days': days.toString()})).map(Reminder.fromJson).toList();

  /// `GET /portal/notifications`.
  Future<List<OwnerNotification>> getNotifications() async =>
      dataList(await _getJson('/portal/notifications')).map(OwnerNotification.fromJson).toList();

  /// `POST /portal/notifications/{id}/read`.
  Future<void> markNotificationRead(String id) =>
      _send('POST', '/portal/notifications/${Uri.encodeComponent(id)}/read', body: const <String, dynamic>{});

  /// `POST /portal/devices` (iza PUSH_ENABLED na serveru). Vraća `false` kad server odgovori 404
  /// `push_disabled` — to nije greška, samo znači da push još nije uključen.
  Future<bool> registerDevice({required String pushToken, required String platform}) async {
    try {
      await _send('POST', '/portal/devices', body: <String, dynamic>{'token': pushToken, 'platform': platform});
      return true;
    } on PortalApiException catch (e) {
      if (e.statusCode == 404) return false;
      rethrow;
    }
  }

  /// `DELETE /portal/devices` — odjava uređaja (npr. pri odjavi iz aplikacije).
  Future<void> unregisterDevice(String pushToken) =>
      _send('DELETE', '/portal/devices', body: <String, dynamic>{'token': pushToken});

  // --- Saglasnosti i izvoz ---------------------------------------------------------------------

  /// `GET /portal/consents` — saglasnosti (oblik: id, kind, animal, purpose, status, expires_at, is_active).
  Future<List<Map<String, dynamic>>> getConsents() async => dataList(await _getJson('/portal/consents'));

  /// `POST /portal/consents/{id}/revoke` — opoziv dijeljenja kartona.
  Future<void> revokeConsent(String id, {String reason = 'owner_portal'}) =>
      _send('POST', '/portal/consents/${Uri.encodeComponent(id)}/revoke', body: <String, dynamic>{'reason': reason});

  /// `POST /portal/animals/{id}/shares` — dijeljenje kartona jedne životinje sa DRUGOM ambulantom iz
  /// javnog direktorijuma (kategorije, svrha, rok najviše 365 dana).
  Future<void> shareRecord(
    String animalId, {
    required int recipientOrganizationId,
    required List<String> categories,
    required String purpose,
    int? days,
  }) =>
      _send('POST', '/portal/animals/${Uri.encodeComponent(animalId)}/shares', body: <String, dynamic>{
        'recipient_organization_id': recipientOrganizationId,
        'categories': categories,
        'purpose': purpose,
        if (days != null) 'days': days,
      });

  /// `GET /portal/marketing-consents`.
  Future<List<Map<String, dynamic>>> getMarketingConsents() async => dataList(await _getJson('/portal/marketing-consents'));

  /// `POST /portal/marketing-consents/{purpose}` — pristanak uz verziju teksta koja je prikazana.
  Future<void> grantMarketingConsent(String purpose, String noticeVersion) =>
      _send('POST', '/portal/marketing-consents/${Uri.encodeComponent(purpose)}', body: <String, dynamic>{'notice_version': noticeVersion});

  /// `POST /portal/marketing-consents/{purpose}/revoke`.
  Future<void> revokeMarketingConsent(String purpose) =>
      _send('POST', '/portal/marketing-consents/${Uri.encodeComponent(purpose)}/revoke', body: const <String, dynamic>{});

  /// `GET /portal/export` — izvoz podataka (GDPR).
  Future<Map<String, dynamic>> exportData() async {
    final Map<String, dynamic> json = await _getJson('/portal/export');
    return (json['data'] as Map<String, dynamic>?) ?? const <String, dynamic>{};
  }

  // --- Transport -------------------------------------------------------------------------------

  Map<String, String> get _authHeaders => <String, String>{'Accept': 'application/json', 'Authorization': 'Bearer $token'};

  Future<Map<String, dynamic>> _getJson(String path, [Map<String, String> query = const <String, String>{}]) async {
    final http.Response r = await _raw('GET', path, query: query);
    return jsonDecode(utf8.decode(r.bodyBytes)) as Map<String, dynamic>;
  }

  Future<void> _send(String method, String path, {required Map<String, dynamic> body}) async {
    await _raw(method, path, body: body);
  }

  Future<http.Response> _raw(String method, String path, {Map<String, String> query = const <String, String>{}, Map<String, dynamic>? body}) async {
    final Uri uri = Uri.parse('$_baseUrl$path').replace(queryParameters: query.isEmpty ? null : query);
    final Map<String, String> headers = <String, String>{..._authHeaders, if (body != null) 'Content-Type': 'application/json'};
    final http.Response response;
    switch (method) {
      case 'POST':
        response = await _client.post(uri, headers: headers, body: jsonEncode(body ?? const <String, dynamic>{})).timeout(apiTimeout);
      case 'DELETE':
        final http.Request req = http.Request('DELETE', uri)
          ..headers.addAll(headers)
          ..body = jsonEncode(body ?? const <String, dynamic>{});
        response = await http.Response.fromStream(await _client.send(req).timeout(apiTimeout));
      default:
        response = await _client.get(uri, headers: headers).timeout(apiTimeout);
    }
    _ensure(response, const <int>[200, 201, 204]);
    return response;
  }

  static String _date(DateTime value) =>
      '${value.year.toString().padLeft(4, '0')}-${value.month.toString().padLeft(2, '0')}-${value.day.toString().padLeft(2, '0')}';
}

void _ensure(http.Response r, List<int> ok) {
  if (ok.contains(r.statusCode)) return;
  String? code;
  String? message;
  try {
    final Object? json = jsonDecode(utf8.decode(r.bodyBytes));
    if (json is Map<String, dynamic>) {
      code = asString(json['code']);
      message = asString(json['message']);
    }
  } on FormatException {
    // tijelo nije JSON: samo statusni kod
  }
  throw PortalApiException(r.statusCode, code: code, message: message);
}
