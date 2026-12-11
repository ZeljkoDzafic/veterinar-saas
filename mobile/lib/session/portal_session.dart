import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;

import '../api/portal_api.dart';
import '../models/owner_feed.dart';

/// Gdje se čuva token prijave. U aplikaciji je to sigurno skladište uređaja (Keystore/Keychain),
/// u testovima memorija. Token se NIKAD ne loguje i ne ide u običan SharedPreferences.
abstract class TokenStore {
  Future<String?> read();
  Future<void> write(String token);
  Future<void> clear();
}

class SecureTokenStore implements TokenStore {
  SecureTokenStore([FlutterSecureStorage? storage]) : _storage = storage ?? const FlutterSecureStorage();

  static const String _key = 'portal_token';
  final FlutterSecureStorage _storage;

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String token) => _storage.write(key: _key, value: token);

  @override
  Future<void> clear() => _storage.delete(key: _key);
}

class MemoryTokenStore implements TokenStore {
  MemoryTokenStore([this._token]);

  String? _token;

  @override
  Future<String?> read() async => _token;

  @override
  Future<void> write(String token) async => _token = token;

  @override
  Future<void> clear() async => _token = null;
}

enum SessionStatus { restoring, signedOut, signedIn }

/// Stanje prijave vlasnika. Portal je tab, ne gate (AGENTS.md pravilo 8): bez prijave rade
/// direktorijum i hitna pomoć, a ovaj objekat samo odlučuje šta tab "Moj portal" prikazuje.
class PortalSession extends ChangeNotifier {
  PortalSession({required TokenStore store, http.Client? client, String? baseUrl})
      : _store = store,
        _client = client,
        _baseUrl = baseUrl;

  final TokenStore _store;
  final http.Client? _client;
  final String? _baseUrl;

  SessionStatus _status = SessionStatus.restoring;
  PortalApi? _api;
  OwnerProfile? _owner;

  SessionStatus get status => _status;
  PortalApi? get api => _api;
  OwnerProfile? get owner => _owner;

  PortalAuthApi get authApi => PortalAuthApi(client: _client, baseUrl: _baseUrl);

  /// Učitava sačuvani token pri pokretanju (bez mrežnog poziva; 401 se hvata pri prvom zahtjevu).
  Future<void> restore() async {
    String? token;
    try {
      token = await _store.read();
    } catch (_) {
      token = null; // skladište nedostupno: tretira se kao odjavljen
    }
    if (token == null || token.isEmpty) {
      _status = SessionStatus.signedOut;
    } else {
      _api = PortalApi(client: _client, baseUrl: _baseUrl, token: token);
      _status = SessionStatus.signedIn;
    }
    notifyListeners();
  }

  Future<void> signIn(PortalLogin login) async {
    await _store.write(login.token);
    _api = PortalApi(client: _client, baseUrl: _baseUrl, token: login.token);
    _owner = login.owner;
    _status = SessionStatus.signedIn;
    notifyListeners();
  }

  /// Odjava: opoziva token na serveru (best-effort) pa briše lokalni.
  Future<void> signOut() async {
    final PortalApi? api = _api;
    if (api != null) {
      try {
        await api.logout();
      } catch (_) {
        // offline ili već opozvan: lokalna odjava ide svejedno
      }
    }
    await _clear();
  }

  /// Server je odgovorio 401: token je istekao ili opozvan.
  Future<void> expire() => _clear();

  Future<void> _clear() async {
    try {
      await _store.clear();
    } catch (_) {}
    _api = null;
    _owner = null;
    _status = SessionStatus.signedOut;
    notifyListeners();
  }
}
