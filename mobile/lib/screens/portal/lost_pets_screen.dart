import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../models/owner_extras.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';
import 'owner_home_screen.dart';

/// Moje prijave izgubljenih ljubimaca + nova prijava. Koordinate se ne šalju nikada: samo opis područja.
class LostPetsScreen extends StatefulWidget {
  const LostPetsScreen({super.key});

  @override
  State<LostPetsScreen> createState() => _LostPetsScreenState();
}

class _LostPetsScreenState extends State<LostPetsScreen> {
  int _version = 0;

  void _snack(String text) {
    final ScaffoldMessengerState m = ScaffoldMessenger.of(context);
    m.hideCurrentSnackBar(); // novija poruka zamjenjuje staru umjesto da čeka u redu
    m.showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _newReport() async {
    final bool? created = await Navigator.of(context).push<bool>(MaterialPageRoute<bool>(
      builder: (BuildContext _) => OwnerScopeBridge(from: context, child: const LostPetReportForm()),
    ));
    if (created == true && mounted) {
      _snack(AppLocalizations.of(context)!.lostReported);
      setState(() => _version++);
    }
  }

  Future<void> _resolve(LostPetReport r, String status) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    try {
      await scope.api.resolveLostPet(r.id, status: status);
      if (!mounted) return;
      _snack(l10n.lostResolved);
      setState(() => _version++);
    } on PortalApiException catch (e) {
      if (!mounted) return;
      if (e.isUnauthorized) {
        await scope.session.expire();
      } else {
        _snack(e.statusCode == 422 ? (e.message ?? l10n.loadFailed) : l10n.loadFailed);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.lostPets)),
      floatingActionButton: FloatingActionButton.extended(onPressed: _newReport, icon: const Icon(Icons.add_alert_outlined), label: Text(l10n.reportLostPet)),
      body: AsyncSection<List<LostPetReport>>(
        key: ValueKey<int>(_version),
        load: (PortalApi a) => a.getLostPets(),
        builder: (BuildContext context, List<LostPetReport> items) {
          if (items.isEmpty) return SilhouetteEmpty(title: l10n.noLostReports, message: l10n.noLostReportsMessage);
          return ListView(
            padding: const EdgeInsets.fromLTRB(VetTokens.spaceMd, VetTokens.spaceMd, VetTokens.spaceMd, 96),
            children: <Widget>[for (final LostPetReport r in items) _card(l10n, r)],
          );
        },
      ),
    );
  }

  Widget _card(AppLocalizations l10n, LostPetReport r) {
    final ThemeData theme = Theme.of(context);
    final String status = switch (r.status) {
      'active' => l10n.lostStatusActive,
      'found' => l10n.lostStatusFound,
      'closed' => l10n.lostStatusClosed,
      _ => r.status,
    };
    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
          Row(children: <Widget>[
            Expanded(child: Text(r.animalName ?? '', style: theme.textTheme.titleMedium)),
            Chip(
              label: Text(status),
              backgroundColor: r.isActive ? theme.colorScheme.tertiaryContainer : theme.colorScheme.primaryContainer,
              side: BorderSide.none,
            ),
          ]),
          if (r.lastSeenArea != null) Text(l10n.lostLastSeenArea(r.lastSeenArea!), style: theme.textTheme.bodyMedium),
          if (r.lastSeenAt != null) Text(l10n.lostLastSeenAt(fmtDate(r.lastSeenAt)), style: theme.textTheme.bodySmall),
          if (r.description != null) Padding(padding: const EdgeInsets.only(top: 4), child: Text(r.description!, style: theme.textTheme.bodyMedium)),
          if (r.isActive)
            Wrap(spacing: VetTokens.spaceSm, children: <Widget>[
              TextButton.icon(onPressed: () => _resolve(r, 'found'), icon: const Icon(Icons.check_circle_outline, size: 18), label: Text(l10n.markFound)),
              TextButton.icon(onPressed: () => _resolve(r, 'closed'), icon: const Icon(Icons.cancel_outlined, size: 18), label: Text(l10n.closeReport)),
            ]),
        ]),
      ),
    );
  }
}

/// Obrazac nove prijave. Vraća `true` kad je prijava poslana.
class LostPetReportForm extends StatefulWidget {
  const LostPetReportForm({super.key});

  @override
  State<LostPetReportForm> createState() => _LostPetReportFormState();
}

class _LostPetReportFormState extends State<LostPetReportForm> {
  final TextEditingController _area = TextEditingController();
  final TextEditingController _description = TextEditingController();
  Future<List<Animal>>? _animals;
  String? _animalId;
  DateTime? _lastSeen;
  bool _showName = false;
  bool _busy = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    _animals ??= OwnerScope.of(context).api.getAnimals();
  }

  @override
  void dispose() {
    _area.dispose();
    _description.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final DateTime now = DateTime.now();
    final DateTime? d = await showDatePicker(context: context, initialDate: _lastSeen ?? now, firstDate: now.subtract(const Duration(days: 365)), lastDate: now);
    if (d != null) setState(() => _lastSeen = d);
  }

  Future<void> _submit() async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final NavigatorState nav = Navigator.of(context);
    final ScaffoldMessengerState messenger = ScaffoldMessenger.of(context);
    setState(() => _busy = true);
    try {
      await scope.api.reportLostPet(
        animalId: _animalId!,
        area: _area.text,
        lastSeenAt: _lastSeen,
        description: _description.text,
        showAnimalName: _showName,
      );
      nav.pop(true);
    } on PortalApiException catch (e) {
      if (e.isUnauthorized) {
        await scope.session.expire();
        return;
      }
      messenger.showSnackBar(SnackBar(content: Text(e.statusCode == 409 ? l10n.lostAlreadyActive : (e.message ?? l10n.loadFailed))));
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.reportLostPet)),
      body: FutureBuilder<List<Animal>>(
        future: _animals,
        builder: (BuildContext context, AsyncSnapshot<List<Animal>> snap) {
          if (snap.connectionState != ConnectionState.done) return const Center(child: CircularProgressIndicator());
          if (snap.hasError) return LoadError(onRetry: () => setState(() => _animals = OwnerScope.of(context).api.getAnimals()));
          final List<Animal> pets = snap.requireData;
          if (pets.isEmpty) return SilhouetteEmpty(title: l10n.petNoPets, message: l10n.petNoPetsMessage);
          return ListView(padding: const EdgeInsets.all(VetTokens.spaceMd), children: <Widget>[
            Text(l10n.lostPrivacyNote, style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant)),
            const SizedBox(height: VetTokens.spaceMd),
            DropdownButtonFormField<String>(
              key: const Key('lost-animal'),
              initialValue: _animalId,
              decoration: InputDecoration(labelText: l10n.lostWhichPet),
              items: <DropdownMenuItem<String>>[for (final Animal a in pets) DropdownMenuItem<String>(value: a.id, child: Text(a.name))],
              onChanged: (String? v) => setState(() => _animalId = v),
            ),
            const SizedBox(height: VetTokens.spaceMd),
            TextField(controller: _area, maxLength: 160, decoration: InputDecoration(labelText: l10n.lostAreaLabel)),
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: const Icon(Icons.event_outlined),
              title: Text(_lastSeen == null ? l10n.lostPickDate : l10n.lostLastSeenAt(fmtDate(_lastSeen))),
              onTap: _pickDate,
            ),
            TextField(controller: _description, maxLength: 1000, maxLines: 4, decoration: InputDecoration(labelText: l10n.lostDescriptionLabel)),
            SwitchListTile(contentPadding: EdgeInsets.zero, value: _showName, onChanged: (bool v) => setState(() => _showName = v), title: Text(l10n.lostShowName)),
            const SizedBox(height: VetTokens.spaceMd),
            FilledButton(onPressed: _animalId == null || _busy ? null : _submit, child: Text(l10n.lostSubmit)),
          ]);
        },
      ),
    );
  }
}
