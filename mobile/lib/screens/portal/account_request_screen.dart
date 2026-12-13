import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../config.dart';
import '../../l10n/app_localizations.dart';
import '../../theme/vet_tokens.dart';

/// Zahtjev za brisanje naloga ili izvoz podataka iz aplikacije (Play i Apple traže put unutar aplikacije).
/// Isti tok kao web obrazac: e-adresa, isti neutralan odgovor za svaku adresu, jednokratan link stiže e-poštom i
/// posljedicu ima tek potvrda na toj stranici. Aplikacija ne zna postoji li nalog i to ne otkriva.
class AccountRequestScreen extends StatefulWidget {
  const AccountRequestScreen({super.key, this.authApi});

  /// Za testove; inače se koristi [PortalAuthApi] sa [apiBaseUrl].
  final PortalAuthApi? authApi;

  @override
  State<AccountRequestScreen> createState() => _AccountRequestScreenState();
}

class _AccountRequestScreenState extends State<AccountRequestScreen> {
  final TextEditingController _email = TextEditingController();
  bool _busy = false;
  String? _message;

  @override
  void dispose() {
    _email.dispose();
    super.dispose();
  }

  bool get _validEmail => RegExp(r'^[^@\s]+@[^@\s]+\.[^@\s]+$').hasMatch(_email.text.trim());

  Future<void> _send(String kind) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    if (!_validEmail) {
      setState(() => _message = l10n.deleteAccountInvalidEmail);
      return;
    }
    setState(() {
      _busy = true;
      _message = null;
    });
    try {
      await (widget.authApi ?? PortalAuthApi(baseUrl: apiBaseUrl)).requestAccountAction(_email.text, kind: kind);
      if (!mounted) return;
      setState(() => _message = l10n.deleteAccountSent);
    } on PortalApiException {
      if (!mounted) return;
      setState(() => _message = l10n.loadFailed);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.deleteAccountTitle)),
      body: ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: <Widget>[
          Text(l10n.deleteAccountHelp),
          const SizedBox(height: VetTokens.spaceMd),
          TextField(
            controller: _email,
            keyboardType: TextInputType.emailAddress,
            autofillHints: const <String>[AutofillHints.email],
            decoration: InputDecoration(labelText: l10n.deleteAccountEmail),
          ),
          const SizedBox(height: VetTokens.spaceMd),
          FilledButton.tonal(onPressed: _busy ? null : () => _send('export'), child: Text(l10n.deleteAccountRequestExport)),
          const SizedBox(height: VetTokens.spaceSm),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Theme.of(context).colorScheme.error),
            onPressed: _busy ? null : () => _send('delete'),
            child: Text(l10n.deleteAccountRequestDelete),
          ),
          if (_message != null) Padding(padding: const EdgeInsets.only(top: VetTokens.spaceMd), child: Text(_message!, key: const ValueKey<String>('account-request-message'))),
          const SizedBox(height: VetTokens.spaceMd),
          Text(l10n.deleteAccountNote, style: Theme.of(context).textTheme.bodySmall),
        ],
      ),
    );
  }
}
