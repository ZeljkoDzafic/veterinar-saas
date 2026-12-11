import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/api/portal_api.dart';
import 'package:veterinarian_saas_mobile/models/owner_feed.dart';
import 'package:veterinarian_saas_mobile/push/push_registration.dart';
import 'package:veterinarian_saas_mobile/session/portal_session.dart';
import 'package:veterinarian_saas_mobile/util/file_opener.dart';

import 'support/harness.dart';

class _Source implements PushTokenSource {
  _Source(this.token);

  final String? token;

  @override
  String get platform => 'android';

  @override
  Future<String?> currentToken() async => token;
}

void main() {
  group('PortalSession', () {
    test('restores a stored token without any network call', () async {
      final FakeServer s = FakeServer(<String, Handler>{});
      final PortalSession session = PortalSession(store: MemoryTokenStore('stored'), client: s.client, baseUrl: testBase);
      expect(session.status, SessionStatus.restoring);
      await session.restore();
      expect(session.status, SessionStatus.signedIn);
      expect(session.api!.token, 'stored');
      expect(s.requests, isEmpty);
    });

    test('no stored token means signed out', () async {
      final PortalSession session = PortalSession(store: MemoryTokenStore());
      await session.restore();
      expect(session.status, SessionStatus.signedOut);
      expect(session.api, isNull);
    });

    test('signIn persists the token; signOut revokes it on the server and clears it', () async {
      final MemoryTokenStore store = MemoryTokenStore();
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/auth/logout': (_) => json(<String, dynamic>{'message': 'ok'})});
      final PortalSession session = PortalSession(store: store, client: s.client, baseUrl: testBase);
      await session.signIn(const PortalLogin(token: 'abc', owner: OwnerProfile(name: 'Amra')));
      expect(await store.read(), 'abc');
      expect(session.owner!.name, 'Amra');
      await session.signOut();
      expect(s.requests.single.headers['Authorization'], 'Bearer abc');
      expect(await store.read(), isNull);
      expect(session.status, SessionStatus.signedOut);
    });

    test('signOut still clears locally when the server is unreachable', () async {
      final MemoryTokenStore store = MemoryTokenStore('abc');
      final PortalSession session = PortalSession(store: store, client: FakeServer(<String, Handler>{'POST /api/portal/auth/logout': (_) => json(<String, dynamic>{}, 500)}).client, baseUrl: testBase);
      await session.restore();
      await session.signOut();
      expect(await store.read(), isNull);
      expect(session.status, SessionStatus.signedOut);
    });

    test('expire clears the session after a 401', () async {
      final MemoryTokenStore store = MemoryTokenStore('abc');
      final PortalSession session = PortalSession(store: store);
      await session.restore();
      await session.expire();
      expect(session.status, SessionStatus.signedOut);
      expect(await store.read(), isNull);
    });
  });

  group('PushRegistrar', () {
    test('does nothing while the flag is off, even with a token', () async {
      final FakeServer s = FakeServer(<String, Handler>{});
      final PushRegistrar r = PushRegistrar(source: _Source('t' * 30), enabled: false);
      expect(await r.register(apiFor(s)), PushRegistrationResult.disabledInApp);
      expect(s.requests, isEmpty);
    });

    test('flag on but no token (Firebase not wired) does not call the server', () async {
      final FakeServer s = FakeServer(<String, Handler>{});
      const PushRegistrar r = PushRegistrar(source: NoPushTokenSource(), enabled: true);
      expect(await r.register(apiFor(s)), PushRegistrationResult.noToken);
      expect(s.requests, isEmpty);
    });

    test('registers when enabled and a token exists', () async {
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/devices': (_) => json(<String, dynamic>{'registered': true}, 201)});
      final PushRegistrar r = PushRegistrar(source: _Source('t' * 30), enabled: true);
      expect(await r.register(apiFor(s)), PushRegistrationResult.registered);
    });

    test('server without PUSH_ENABLED answers 404 and that is reported, not thrown', () async {
      final FakeServer s = FakeServer(<String, Handler>{'POST /api/portal/devices': (_) => json(<String, dynamic>{'code': 'push_disabled'}, 404)});
      final PushRegistrar r = PushRegistrar(source: _Source('t' * 30), enabled: true);
      expect(await r.register(apiFor(s)), PushRegistrationResult.disabledOnServer);
    });

    test('too short a token is ignored (server requires at least 20 chars)', () async {
      final FakeServer s = FakeServer(<String, Handler>{});
      final PushRegistrar r = PushRegistrar(source: _Source('short'), enabled: true);
      expect(await r.register(apiFor(s)), PushRegistrationResult.noToken);
    });
  });

  test('safeFileName strips paths and odd characters', () {
    expect(safeFileName('../../etc/passwd'), 'passwd');
    expect(safeFileName(r'C:\x\nalaz Å.pdf'), 'nalaz__.pdf');
    expect(safeFileName(''), 'dokument');
  });
}
