import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../api/veterinarian_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../session/portal_session.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/animal_silhouette.dart';

/// Prijava: broj telefona → jednokratni kod (SMS) → token. Server na `send` odgovara isto za svaki broj.
class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key, required this.session, this.practicesApi});

  final PortalSession session;

  /// Javni API za izbor ambulante (zamjenjiv u testovima).
  final VeterinarianApi? practicesApi;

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
  bool _practiceRequired = false;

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
        _info = '${l10n.codeSentInfo}\n${l10n.codeNoChannelHint}';
      });
    } on PortalApiException catch (e) {
      if (mounted) {
        setState(() {
          if (e.statusCode == 422) {
            // Server traži ambulantu (PORTAL_OTP_REQUIRE_PRACTICE): ostaje na prvom koraku.
            _practiceRequired = true;
            _error = l10n.practiceRequiredError;
          } else {
            _error = e.statusCode == 429 ? l10n.tooManyAttempts : l10n.loginFailed;
          }
        });
      }
    } catch (_) {
      if (mounted) setState(() => _error = l10n.loginFailed);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _pickPractice() async {
    final PracticeChoice? picked = await showModalBottomSheet<PracticeChoice>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      builder: (BuildContext ctx) => _PracticePicker(api: widget.practicesApi ?? VeterinarianApi()),
    );
    if (picked != null && mounted) setState(() => _practice.text = picked.slug);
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
              decoration: InputDecoration(
                labelText: _practiceRequired ? l10n.practiceCodeRequiredLabel : l10n.practiceCodeLabel,
                helperText: l10n.practiceCodeHelp,
                suffixIcon: IconButton(
                  key: const Key('pick-practice'),
                  tooltip: l10n.choosePractice,
                  icon: const Icon(Icons.local_hospital_outlined),
                  onPressed: _codeSent || _busy ? null : _pickPractice,
                ),
              ),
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

/// Izbor ambulante po gradu (`GET /public/practices?city=`): vraća [PracticeChoice] čiji `slug` ide u prijavu.
class _PracticePicker extends StatefulWidget {
  const _PracticePicker({required this.api});

  final VeterinarianApi api;

  @override
  State<_PracticePicker> createState() => _PracticePickerState();
}

class _PracticePickerState extends State<_PracticePicker> {
  final TextEditingController _city = TextEditingController();
  Future<List<PracticeChoice>>? _future;

  @override
  void initState() {
    super.initState();
    _future = widget.api.practiceChoices();
  }

  @override
  void dispose() {
    _city.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SizedBox(
        height: 420,
        child: Column(children: <Widget>[
          Padding(
            padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceMd),
            child: TextField(
              controller: _city,
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(hintText: l10n.practicePickerCity, prefixIcon: const Icon(Icons.search)),
              onSubmitted: (String v) => setState(() => _future = widget.api.practiceChoices(city: v)),
            ),
          ),
          Expanded(
            child: FutureBuilder<List<PracticeChoice>>(
              future: _future,
              builder: (BuildContext context, AsyncSnapshot<List<PracticeChoice>> snap) {
                if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
                if (snap.hasError) return Center(child: Text(l10n.loadFailed));
                final List<PracticeChoice> items = snap.requireData;
                if (items.isEmpty) return Center(child: Text(l10n.directoryBihEmpty));
                return ListView(children: <Widget>[
                  for (final PracticeChoice p in items)
                    ListTile(
                      leading: const Icon(Icons.local_hospital_outlined),
                      title: Text(p.name),
                      subtitle: p.city == null ? null : Text(p.city!),
                      onTap: () => Navigator.of(context).pop(p),
                    ),
                ]);
              },
            ),
          ),
        ]),
      ),
    );
  }
}
