import 'package:flutter/material.dart';
import 'package:qr_flutter/qr_flutter.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../models/owner_extras.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';

/// QR profil ljubimca: isključen dok ga vlasnik sam ne uključi (opt-in), uz izbor šta se vidi,
/// rotaciju (stari QR prestaje važiti) i opoziv. QR se crta iz javne adrese koju vraća server.
class PetQrScreen extends StatefulWidget {
  const PetQrScreen({super.key, required this.animal});

  final Animal animal;

  @override
  State<PetQrScreen> createState() => _PetQrScreenState();
}

class _PetQrScreenState extends State<PetQrScreen> {
  PetPublicProfile? _profile;
  Future<PetPublicProfile>? _future;
  bool _showName = false;
  bool _showMicrochip = false;
  bool _busy = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _future ??= OwnerScope.of(context).api.getPetProfile(widget.animal.id);
  }

  Future<void> _run(Future<PetPublicProfile> Function(PortalApi api) action, {String? okText}) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final ScaffoldMessengerState messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      final PetPublicProfile p = await action(scope.api);
      if (!mounted) return;
      setState(() {
        _profile = p;
        _busy = false;
      });
      if (okText != null) messenger.showSnackBar(SnackBar(content: Text(okText)));
    } on PortalApiException catch (e) {
      if (e.isUnauthorized) {
        await scope.session.expire();
        return;
      }
      messenger.showSnackBar(SnackBar(content: Text(l10n.loadFailed)));
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<bool> _confirm(String title, String message, String action) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final bool? ok = await showDialog<bool>(
      context: context,
      builder: (BuildContext ctx) => AlertDialog(
        title: Text(title),
        content: Text(message),
        actions: <Widget>[
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.of(ctx).pop(true), child: Text(action)),
        ],
      ),
    );
    return ok == true;
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.qrProfileTitle(widget.animal.name))),
      body: FutureBuilder<PetPublicProfile>(
        future: _future,
        builder: (BuildContext context, AsyncSnapshot<PetPublicProfile> snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) {
            return LoadError(onRetry: () => setState(() => _future = OwnerScope.of(context).api.getPetProfile(widget.animal.id)));
          }
          final PetPublicProfile p = _profile ?? snap.requireData;
          return ListView(padding: const EdgeInsets.all(VetTokens.spaceMd), children: <Widget>[
            if (p.enabled && p.url != null) ..._enabled(l10n, p) else ..._disabled(l10n),
          ]);
        },
      ),
    );
  }

  List<Widget> _disabled(AppLocalizations l10n) {
    final ThemeData theme = Theme.of(context);
    return <Widget>[
      Card(
        child: Padding(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
            Text(l10n.qrOffTitle, style: theme.textTheme.titleMedium),
            const SizedBox(height: VetTokens.spaceSm),
            Text(l10n.qrExplain),
          ]),
        ),
      ),
      SwitchListTile(value: _showName, onChanged: (bool v) => setState(() => _showName = v), title: Text(l10n.qrShowName)),
      SwitchListTile(value: _showMicrochip, onChanged: (bool v) => setState(() => _showMicrochip = v), title: Text(l10n.qrShowMicrochip)),
      const SizedBox(height: VetTokens.spaceMd),
      FilledButton.icon(
        onPressed: _busy ? null : () => _run((PortalApi a) => a.enablePetProfile(widget.animal.id, showName: _showName, showMicrochip: _showMicrochip)),
        icon: const Icon(Icons.qr_code_2_rounded),
        label: Text(l10n.qrEnable),
      ),
    ];
  }

  List<Widget> _enabled(AppLocalizations l10n, PetPublicProfile p) {
    final ThemeData theme = Theme.of(context);
    return <Widget>[
      Center(
        child: Container(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          decoration: BoxDecoration(color: Colors.white, borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
          child: QrImageView(key: const Key('pet-qr'), data: p.url!, size: 220, backgroundColor: Colors.white, semanticsLabel: l10n.qrProfileTitle(widget.animal.name)),
        ),
      ),
      const SizedBox(height: VetTokens.spaceSm),
      Center(child: SelectableText(p.url!, style: theme.textTheme.bodySmall, textAlign: TextAlign.center)),
      const SizedBox(height: VetTokens.spaceMd),
      Text(l10n.qrVisibleFields(p.showName ? l10n.qrShowName : '—', p.showMicrochip ? l10n.qrShowMicrochip : '—'), style: theme.textTheme.bodySmall),
      const SizedBox(height: VetTokens.spaceMd),
      OutlinedButton.icon(
        onPressed: _busy
            ? null
            : () async {
                if (await _confirm(l10n.qrRotate, l10n.qrRotateConfirm, l10n.qrRotate)) {
                  await _run((PortalApi a) => a.rotatePetProfile(widget.animal.id), okText: l10n.qrRotated);
                }
              },
        icon: const Icon(Icons.autorenew_rounded),
        label: Text(l10n.qrRotate),
      ),
      const SizedBox(height: VetTokens.spaceSm),
      OutlinedButton.icon(
        onPressed: _busy
            ? null
            : () async {
                if (await _confirm(l10n.qrRevoke, l10n.qrRevokeConfirm, l10n.qrRevoke)) {
                  await _run((PortalApi a) => a.disablePetProfile(widget.animal.id), okText: l10n.qrRevoked);
                }
              },
        icon: const Icon(Icons.block_rounded),
        label: Text(l10n.qrRevoke),
        style: OutlinedButton.styleFrom(foregroundColor: theme.colorScheme.error),
      ),
    ];
  }
}
