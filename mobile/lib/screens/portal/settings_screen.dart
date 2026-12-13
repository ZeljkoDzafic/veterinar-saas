import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../push/push_registration.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';
import 'account_request_screen.dart';

/// Postavke vlasnika: račun, status push obavještenja, saglasnosti za dijeljenje kartona, odjava.
class OwnerSettingsScreen extends StatelessWidget {
  const OwnerSettingsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final ThemeData theme = Theme.of(context);
    final String? name = scope.session.owner?.name;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.settings)),
      body: ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: <Widget>[
          SectionTitle(l10n.accountSection),
          Card(
            child: Column(children: <Widget>[
              if (name != null && name.isNotEmpty) ListTile(leading: const Icon(Icons.person_outline_rounded), title: Text(l10n.signedInAs(name))),
              ListTile(
                leading: const Icon(Icons.delete_outline_rounded),
                title: Text(l10n.deleteAccountTitle),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (BuildContext _) => const AccountRequestScreen())),
              ),
              ListTile(
                leading: Icon(Icons.logout_rounded, color: theme.colorScheme.error),
                title: Text(l10n.logout),
                onTap: () => _logout(context),
              ),
            ]),
          ),
          SectionTitle(l10n.pushNotifications),
          const PushStatusTile(),
          SectionTitle(l10n.consents),
          const _ConsentsList(),
        ],
      ),
    );
  }

  Future<void> _logout(BuildContext context) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final NavigatorState nav = Navigator.of(context);
    final bool? ok = await showDialog<bool>(
      context: context,
      builder: (BuildContext ctx) => AlertDialog(
        title: Text(l10n.logout),
        content: Text(l10n.confirmLogout),
        actions: <Widget>[
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: Text(l10n.logout)),
        ],
      ),
    );
    if (ok != true) return;
    await scope.push.unregister(scope.api);
    nav.popUntil((Route<dynamic> r) => r.isFirst);
    await scope.session.signOut();
  }
}

/// Stanje push registracije. Bez Firebase-a i `PUSH_ENABLED` samo kaže da su obavještenja u aplikaciji.
class PushStatusTile extends StatefulWidget {
  const PushStatusTile({super.key});

  @override
  State<PushStatusTile> createState() => _PushStatusTileState();
}

class _PushStatusTileState extends State<PushStatusTile> {
  Future<PushRegistrationResult>? _future;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final OwnerScope scope = OwnerScope.of(context);
    _future ??= scope.push.register(scope.api).catchError((Object _) => PushRegistrationResult.noToken);
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Card(
      child: FutureBuilder<PushRegistrationResult>(
        future: _future,
        builder: (BuildContext context, AsyncSnapshot<PushRegistrationResult> snap) {
          final PushRegistrationResult? r = snap.data;
          final String text = switch (r) {
            null => l10n.loading,
            PushRegistrationResult.disabledInApp => l10n.pushStatusDisabledInApp,
            PushRegistrationResult.noToken => l10n.pushStatusNoToken,
            PushRegistrationResult.disabledOnServer => l10n.pushStatusServerOff,
            PushRegistrationResult.registered => l10n.pushStatusRegistered,
          };
          return ListTile(
            leading: Icon(r == PushRegistrationResult.registered ? Icons.notifications_active_rounded : Icons.notifications_off_outlined),
            title: Text(text),
          );
        },
      ),
    );
  }
}

class _ConsentsList extends StatefulWidget {
  const _ConsentsList();

  @override
  State<_ConsentsList> createState() => _ConsentsListState();
}

class _ConsentsListState extends State<_ConsentsList> {
  int _version = 0;

  Future<void> _revoke(String id) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final ScaffoldMessengerState messenger = ScaffoldMessenger.of(context);
    final bool? ok = await showDialog<bool>(
      context: context,
      builder: (BuildContext ctx) => AlertDialog(
        content: Text(l10n.consentRevokeConfirm),
        actions: <Widget>[
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: Text(l10n.revokeConsent)),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await scope.api.revokeConsent(id);
      messenger.showSnackBar(SnackBar(content: Text(l10n.consentRevoked)));
      if (mounted) setState(() => _version++);
    } on PortalApiException {
      messenger.showSnackBar(SnackBar(content: Text(l10n.loadFailed)));
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    // AsyncSection vraća ListView/Center koji traže ograničenu visinu; ovdje je dio duže liste.
    return FutureBuilder<List<Map<String, dynamic>>>(
      key: ValueKey<int>(_version),
      future: OwnerScope.of(context).api.getConsents(),
      builder: (BuildContext context, AsyncSnapshot<List<Map<String, dynamic>>> snap) {
        if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
        if (snap.hasError) return LoadError(onRetry: () => setState(() => _version++));
        final List<Map<String, dynamic>> rows = snap.requireData;
        if (rows.isEmpty) return Padding(padding: const EdgeInsets.all(VetTokens.spaceMd), child: Text(l10n.consentsEmpty));
        return Column(children: <Widget>[
          for (final Map<String, dynamic> c in rows)
            Card(
              child: ListTile(
                title: Text(<Object?>[c['animal'], c['purpose']].whereType<String>().join(' · ')),
                subtitle: Text(c['is_active'] == true ? l10n.consentStatusActive : l10n.consentStatusInactive),
                trailing: c['is_active'] == true && c['id'] != null
                    ? TextButton(onPressed: () => _revoke(c['id'].toString()), child: Text(l10n.revokeConsent))
                    : null,
              ),
            ),
        ]);
      },
    );
  }
}
