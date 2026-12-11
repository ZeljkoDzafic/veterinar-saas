import 'package:flutter/material.dart';

import '../push/push_registration.dart';
import '../session/portal_session.dart';
import '../util/file_opener.dart';
import 'portal/login_screen.dart';
import 'portal/owner_home_screen.dart';

/// Tab "Moj portal": prijava jednokratnim kodom pa početni ekran vlasnika. Nije gate za ostatak
/// aplikacije — direktorijum i hitna pomoć rade bez prijave (AGENTS.md pravilo 8).
class PortalScreen extends StatelessWidget {
  const PortalScreen({
    super.key,
    required this.session,
    this.opener = const SystemFileOpener(),
    this.push = const _DefaultPush(),
  });

  final PortalSession session;
  final FileOpener opener;
  final PushRegistrar push;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: session,
      builder: (BuildContext context, Widget? _) {
        switch (session.status) {
          case SessionStatus.restoring:
            return const Scaffold(body: Center(child: CircularProgressIndicator()));
          case SessionStatus.signedOut:
            return LoginScreen(session: session);
          case SessionStatus.signedIn:
            return OwnerHomeScreen(session: session, opener: opener, push: push);
        }
      },
    );
  }
}

/// Zadani PushRegistrar: bez izvora tokena (Firebase nije ugrađen), pa je registracija no-op.
class _DefaultPush extends PushRegistrar {
  const _DefaultPush() : super(source: const NoPushTokenSource());
}
