import 'package:flutter/foundation.dart';

import '../api/portal_api.dart';
import '../config.dart';

/// Izvor push tokena uređaja. Aplikacija NEMA FCM/APNs ključeve ni Firebase zavisnost: dok vlasnik
/// proizvoda ne dostavi `google-services.json` / APNs ključ i ne uključi `PUSH_ENABLED`, koristi se
/// [NoPushTokenSource] i registracija se ne pokušava. Kad se Firebase doda, dovoljno je napisati
/// jednu implementaciju ovog interfejsa (token iz `FirebaseMessaging.instance.getToken()`).
abstract class PushTokenSource {
  /// `android`, `ios` ili `web` (vrijednosti koje server prihvata).
  String get platform;

  Future<String?> currentToken();
}

class NoPushTokenSource implements PushTokenSource {
  const NoPushTokenSource();

  @override
  String get platform => defaultTargetPlatform == TargetPlatform.iOS ? 'ios' : 'android';

  @override
  Future<String?> currentToken() async => null;
}

enum PushRegistrationResult {
  /// Flag isključen u aplikaciji (`PUSH_ENABLED` nije zadan).
  disabledInApp,

  /// Nema tokena (Firebase nije ugrađen/odobren).
  noToken,

  /// Server još nema uključen push (404 `push_disabled`).
  disabledOnServer,

  registered,
}

class PushRegistrar {
  const PushRegistrar({required this.source, this.enabled = pushEnabled});

  final PushTokenSource source;
  final bool enabled;

  Future<PushRegistrationResult> register(PortalApi api) async {
    if (!enabled) return PushRegistrationResult.disabledInApp;
    final String? token = await source.currentToken();
    if (token == null || token.length < 20) return PushRegistrationResult.noToken; // server traži min. 20
    final bool ok = await api.registerDevice(pushToken: token, platform: source.platform);
    return ok ? PushRegistrationResult.registered : PushRegistrationResult.disabledOnServer;
  }

  /// Poziva se PRIJE odjave da uređaj ne prima obavještenja za tuđi račun.
  Future<void> unregister(PortalApi api) async {
    if (!enabled) return;
    final String? token = await source.currentToken();
    if (token == null || token.length < 20) return;
    try {
      await api.unregisterDevice(token);
    } catch (_) {}
  }
}
