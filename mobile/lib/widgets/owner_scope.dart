import 'package:flutter/widgets.dart';

import '../api/portal_api.dart';
import '../push/push_registration.dart';
import '../session/portal_session.dart';
import '../util/file_opener.dart';

/// Zavisnosti prijavljenog dijela aplikacije (API klijent, sesija, otvaranje fajlova, push).
/// Ekrani ih čitaju iz konteksta pa se u testovima zamjenjuju lažnim implementacijama.
class OwnerScope extends InheritedWidget {
  const OwnerScope({
    super.key,
    required this.api,
    required this.session,
    required this.opener,
    required this.push,
    required super.child,
  });

  final PortalApi api;
  final PortalSession session;
  final FileOpener opener;
  final PushRegistrar push;

  static OwnerScope of(BuildContext context) {
    final OwnerScope? scope = context.dependOnInheritedWidgetOfExactType<OwnerScope>();
    assert(scope != null, 'OwnerScope nije iznad ovog widgeta');
    return scope!;
  }

  @override
  bool updateShouldNotify(OwnerScope old) => api != old.api || session != old.session || opener != old.opener || push != old.push;
}
