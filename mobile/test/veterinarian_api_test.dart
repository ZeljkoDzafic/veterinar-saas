import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:veterinarian_saas_mobile/api/veterinarian_api.dart';

/// A-12: the visitor's position travels in a POST body, never in a URL (proxy/access logs,
/// browser history, Referer). The server answers 422 to lat/lng in a query string.
void main() {
  test('emergencyNearby sends the coordinates in a POST body and none in the URL', () async {
    late http.Request seen;
    final VeterinarianApi api = VeterinarianApi(
      baseUrl: 'https://example.test/api',
      client: MockClient((http.Request request) async {
        seen = request;
        return http.Response(jsonEncode(<String, dynamic>{'data': <dynamic>[]}), 200);
      }),
    );

    await api.emergencyNearby(lat: 43.8563, lng: 18.4131, species: 'CANINE');

    expect(seen.method, 'POST');
    expect(seen.url.path, '/api/public/emergency/nearby');
    expect(seen.url.query, isEmpty);
    expect(seen.url.toString(), isNot(contains('43.8563')));
    final Map<String, dynamic> body = jsonDecode(seen.body) as Map<String, dynamic>;
    expect(body['lat'], 43.8563);
    expect(body['lng'], 18.4131);
    expect(body['species'], 'CANINE');
  });

  test('emergencyNearby without a position makes no request at all', () async {
    int calls = 0;
    final VeterinarianApi api = VeterinarianApi(
      baseUrl: 'https://example.test/api',
      client: MockClient((http.Request request) async {
        calls++;
        return http.Response('{}', 200);
      }),
    );

    final result = await api.emergencyNearby();

    expect(calls, 0);
    expect(result.type, 'national_number');
  });

  test('searchPractices with coordinates uses POST /public/practices/search and an empty query', () async {
    late http.Request seen;
    final VeterinarianApi api = VeterinarianApi(
      baseUrl: 'https://example.test/api',
      client: MockClient((http.Request request) async {
        seen = request;
        return http.Response(jsonEncode(<String, dynamic>{'items': <dynamic>[]}), 200);
      }),
    );

    await api.searchPractices(lat: 43.85, lng: 18.41, radiusKm: 30, species: 'CANINE');

    expect(seen.method, 'POST');
    expect(seen.url.path, '/api/public/practices/search');
    expect(seen.url.query, isEmpty);
    final Map<String, dynamic> body = jsonDecode(seen.body) as Map<String, dynamic>;
    expect(body['lat'], 43.85);
    expect(body['lng'], 18.41);
    expect(body['species'], 'CANINE');
  });

  test('searchPractices by city stays a GET and never carries coordinates', () async {
    late http.Request seen;
    final VeterinarianApi api = VeterinarianApi(
      baseUrl: 'https://example.test/api',
      client: MockClient((http.Request request) async {
        seen = request;
        return http.Response(jsonEncode(<String, dynamic>{'items': <dynamic>[]}), 200);
      }),
    );

    await api.searchPractices(city: 'Sarajevo');

    expect(seen.method, 'GET');
    expect(seen.url.path, '/api/public/practices');
    expect(seen.url.queryParameters.keys, isNot(contains('lat')));
    expect(seen.url.queryParameters.keys, isNot(contains('lng')));
    expect(seen.url.queryParameters['city'], 'Sarajevo');
  });
}
