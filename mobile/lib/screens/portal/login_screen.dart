import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../session/portal_session.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/animal_silhouette.dart';

/// Prijava: broj telefona → jednokratni kod (SMS) → token. Server na `send` odgovara isto za svaki broj.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.session});

  final PortalSession session;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final TextEditingController _phone = TextEditingController();
  final TextEditingController _practice = TextEditingController();
  final TextEditingController _code = TextEditingController();
  bool _codeSent = false;
  bool _busy = false;
  String? _error;
  String? _info;

  @override
  void dispose() {
    _phone.dispose();
    _practice.dispose();
    _code.dispose();
    super.dispose();
  }

  Future<void> _send() async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    if (_phone.text.trim().isEmpty) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await widget.session.authApi.sendOtp(_phone.text.trim(), practice: _practice.text);
      if (!mounted) return;
      setState(() {
        _codeSent = true;
        _info = l10n.codeSentInfo;
      });
    } on PortalApiException catch (e) {
      if (mounted) setState(() => _error = e.statusCode == 429 ? l10n.tooManyAttempts : l10n.loginFailed);
    } catch (_) {
      if (mounted) setState(() => _error = l10n.loginFailed);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _verify() async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    if (_code.text.trim().length != 6) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final PortalLogin login = await widget.session.authApi.verifyOtp(_phone.text.trim(), _code.text.trim(), practice: _practice.text);
      await widget.session.signIn(login);
    } on PortalApiException catch (e) {
      if (mounted) {
        setState(() => _error = e.statusCode == 401 ? l10n.invalidCode : (e.statusCode == 429 ? l10n.tooManyAttempts : l10n.loginFailed));
      }
    } catch (_) {
      if (mounted) setState(() => _error = l10n.loginFailed);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.tabPortal)),
      body: SafeArea(
        child: ListView(
          padding: const EdgeInsets.all(VetTokens.spaceLg),
          children: <Widget>[
            Center(
              child: Container(
                width: 112,
                height: 112,
                decoration: BoxDecoration(color: theme.colorScheme.primaryContainer, shape: BoxShape.circle),
                alignment: Alignment.center,
                child: const AnimalSilhouette(kind: PetSilhouette.dog, size: 72),
              ),
            ),
            const SizedBox(height: VetTokens.spaceLg),
            Text(l10n.loginTitle, style: theme.textTheme.headlineSmall, textAlign: TextAlign.center),
            const SizedBox(height: VetTokens.spaceSm),
            Text(l10n.loginIntro, style: theme.textTheme.bodyMedium, textAlign: TextAlign.center),
            const SizedBox(height: VetTokens.spaceLg),
            TextField(
              controller: _phone,
              enabled: !_codeSent && !_busy,
              keyboardType: TextInputType.phone,
              autofillHints: const <String>[AutofillHints.telephoneNumber],
              decoration: InputDecoration(labelText: l10n.phoneLabel, prefixIcon: const Icon(Icons.phone_outlined)),
            ),
            const SizedBox(height: VetTokens.spaceMd),
            TextField(
              controller: _practice,
              enabled: !_codeSent && !_busy,
              decoration: InputDecoration(labelText: l10n.practiceCodeLabel, helperText: l10n.practiceCodeHelp),
            ),
            if (_codeSent) ...<Widget>[
              const SizedBox(height: VetTokens.spaceMd),
              TextField(
                controller: _code,
                enabled: !_busy,
                keyboardType: TextInputType.number,
                maxLength: 6,
                autofillHints: const <String>[AutofillHints.oneTimeCode],
                decoration: InputDecoration(labelText: l10n.enterCode, prefixIcon: const Icon(Icons.sms_outlined)),
                onSubmitted: (_) => _verify(),
              ),
            ],
            if (_info != null && _error == null)
              Padding(padding: const EdgeInsets.only(top: VetTokens.spaceSm), child: Text(_info!, style: theme.textTheme.bodySmall)),
            if (_error != null)
              Padding(
                padding: const EdgeInsets.only(top: VetTokens.spaceSm),
                child: Text(_error!, style: theme.textTheme.bodyMedium?.copyWith(color: theme.colorScheme.error), key: const Key('login-error')),
              ),
            const SizedBox(height: VetTokens.spaceMd),
            FilledButton(
              onPressed: _busy ? null : (_codeSent ? _verify : _send),
              child: _busy
                  ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2))
                  : Text(_codeSent ? l10n.verifyOtp : l10n.sendOtp),
            ),
            if (_codeSent)
              TextButton(
                onPressed: _busy
                    ? null
                    : () => setState(() {
                          _codeSent = false;
                          _code.clear();
                          _info = null;
                          _error = null;
                        }),
                child: Text(l10n.changeNumber),
              ),
            const SizedBox(height: VetTokens.spaceLg),
            Text(l10n.portalPublicNote, style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant), textAlign: TextAlign.center),
          ],
        ),
      ),
    );
  }
}
