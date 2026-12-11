import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:veterinarian_saas_mobile/api/portal_api.dart';
import 'package:veterinarian_saas_mobile/l10n/app_localizations.dart';
import 'package:veterinarian_saas_mobile/push/push_registration.dart';
import 'package:veterinarian_saas_mobile/session/portal_session.dart';
import 'package:veterinarian_saas_mobile/theme/app_theme.dart';
import 'package:veterinarian_saas_mobile/util/file_opener.dart';
import 'package:veterinarian_saas_mobile/widgets/owner_scope.dart';

class RecordingOpener implements FileOpener {
  final List<String> opened = <String>[];
  final List<Uint8List> bytes = <Uint8List>[];

  @override
  Future<void> open(String fileName, Uint8List data, {String? mimeType}) async {
    opened.add(fileName);
    bytes.add(data);
  }
}

typedef Handler = http.Response Function(http.Request request);

/// Lažni server: `routes` mapira "METHOD /putanja" na odgovor; sve ostalo je 404. Zahtjevi se bilježe.
class FakeServer {
  FakeServer(this.routes);

  final Map<String, http.Response Function(http.Request)> routes;
  final List<http.Request> requests = <http.Request>[];

  MockClient get client => MockClient((http.Request r) async {
        requests.add(r);
        final Handler? h = routes['${r.method} ${r.url.path}'];
        return h == null ? http.Response('{"message":"nope"}', 404) : h(r);
      });
}

http.Response json(Object body, [int status = 200]) =>
    http.Response(jsonEncode(body), status, headers: const <String, String>{'content-type': 'application/json; charset=utf-8'});

const String testBase = 'https://example.test/api';

PortalApi apiFor(FakeServer s) => PortalApi(client: s.client, baseUrl: testBase, token: 'tok-123');

/// Pumpuje widget u MaterialApp (bs lokalizacija, prava tema) unutar OwnerScope-a.
Widget scoped(Widget child, {required FakeServer server, RecordingOpener? opener, PortalSession? session, PushRegistrar? push, Locale locale = const Locale('bs')}) {
  final PortalApi api = apiFor(server);
  final PortalSession sess = session ?? PortalSession(store: MemoryTokenStore('tok-123'), client: server.client, baseUrl: testBase);
  return MaterialApp(
    locale: locale,
    localizationsDelegates: AppLocalizations.localizationsDelegates,
    supportedLocales: AppLocalizations.supportedLocales,
    theme: AppTheme.light(),
    home: OwnerScope(
      api: api,
      session: sess,
      opener: opener ?? RecordingOpener(),
      push: push ?? const PushRegistrar(source: NoPushTokenSource(), enabled: false),
      child: Scaffold(body: child),
    ),
  );
}

String isoIn(Duration d) => DateTime.now().add(d).toUtc().toIso8601String();
String dateIn(Duration d) => DateTime.now().add(d).toIso8601String().substring(0, 10);
