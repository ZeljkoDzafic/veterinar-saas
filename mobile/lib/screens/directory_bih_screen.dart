import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/veterinarian_api.dart';
import '../l10n/app_localizations.dart';
import '../models/directory_profile.dart';
import '../theme/vet_tokens.dart';

/// Imenik veterinarskih ustanova u BiH (`/public/directory`). Javan je: radi bez prijave.
class DirectoryBihScreen extends StatefulWidget {
  const DirectoryBihScreen({super.key, this.api});

  final VeterinarianApi? api;

  @override
  State<DirectoryBihScreen> createState() => _DirectoryBihScreenState();
}

class _DirectoryBihScreenState extends State<DirectoryBihScreen> {
  late final VeterinarianApi _api = widget.api ?? VeterinarianApi();
  final TextEditingController _query = TextEditingController();
  final List<DirectoryProfile> _items = <DirectoryProfile>[];
  String? _animals;
  bool _emergency = false;
  bool _weekend = false;
  bool _loading = false;
  bool _failed = false;
  bool _hasMore = false;
  int _page = 1;

  @override
  void initState() {
    super.initState();
    _load(reset: true);
  }

  @override
  void dispose() {
    _query.dispose();
    super.dispose();
  }

  Future<void> _load({bool reset = false}) async {
    if (_loading) return;
    if (reset) {
      _page = 1;
      _items.clear();
    }
    setState(() {
      _loading = true;
      _failed = false;
    });
    try {
      final DirectoryPage p = await _api.directory(query: _query.text, animals: _animals, emergency: _emergency, weekend: _weekend, page: _page);
      if (!mounted) return;
      setState(() {
        _items.addAll(p.items);
        _hasMore = p.hasMore;
        _page++;
      });
    } catch (_) {
      if (mounted) setState(() => _failed = true);
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  void _toggle(VoidCallback change) {
    setState(change);
    _load(reset: true);
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.directoryBihTitle)),
      body: Column(children: <Widget>[
        Padding(
          padding: const EdgeInsets.fromLTRB(VetTokens.spaceMd, VetTokens.spaceMd, VetTokens.spaceMd, 0),
          child: TextField(
            controller: _query,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(hintText: l10n.directoryBihSearch, prefixIcon: const Icon(Icons.search)),
            onSubmitted: (_) => _load(reset: true),
          ),
        ),
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceMd, vertical: VetTokens.spaceSm),
          child: Row(children: <Widget>[
            FilterChip(label: Text(l10n.directoryPets), selected: _animals == 'pets', onSelected: (bool v) => _toggle(() => _animals = v ? 'pets' : null)),
            const SizedBox(width: VetTokens.spaceSm),
            FilterChip(label: Text(l10n.directoryLivestock), selected: _animals == 'livestock', onSelected: (bool v) => _toggle(() => _animals = v ? 'livestock' : null)),
            const SizedBox(width: VetTokens.spaceSm),
            FilterChip(label: Text(l10n.directoryEmergency), selected: _emergency, onSelected: (bool v) => _toggle(() => _emergency = v)),
            const SizedBox(width: VetTokens.spaceSm),
            FilterChip(label: Text(l10n.directoryWeekend), selected: _weekend, onSelected: (bool v) => _toggle(() => _weekend = v)),
          ]),
        ),
        Expanded(child: _body(l10n)),
      ]),
    );
  }

  Widget _body(AppLocalizations l10n) {
    if (_items.isEmpty && _loading) return const Center(child: CircularProgressIndicator());
    if (_items.isEmpty && _failed) {
      return Center(child: Column(mainAxisSize: MainAxisSize.min, children: <Widget>[
        Text(l10n.loadFailed),
        const SizedBox(height: VetTokens.spaceSm),
        FilledButton.tonal(onPressed: () => _load(reset: true), child: Text(l10n.retry)),
      ]));
    }
    if (_items.isEmpty) return Center(child: Text(l10n.directoryBihEmpty));
    return ListView(padding: const EdgeInsets.all(VetTokens.spaceMd), children: <Widget>[
      for (final DirectoryProfile p in _items) _ProfileCard(profile: p),
      if (_hasMore) TextButton(onPressed: _loading ? null : () => _load(), child: Text(l10n.directoryBihMore)),
      if (_failed) Center(child: Text(l10n.loadFailed)),
    ]);
  }
}

class _ProfileCard extends StatelessWidget {
  const _ProfileCard({required this.profile});

  final DirectoryProfile profile;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
          Text(profile.name, style: theme.textTheme.titleMedium),
          Text(<String?>[profile.address, profile.city].whereType<String>().join(', '), style: theme.textTheme.bodyMedium),
          if (profile.workingHours != null) Text(profile.workingHours!, style: theme.textTheme.bodySmall),
          const SizedBox(height: VetTokens.spaceSm),
          Wrap(spacing: VetTokens.spaceSm, runSpacing: 4, children: <Widget>[
            if (profile.servesPets) Chip(label: Text(l10n.directoryPets), visualDensity: VisualDensity.compact),
            if (profile.servesLivestock) Chip(label: Text(l10n.directoryLivestock), visualDensity: VisualDensity.compact),
            if (profile.hasEmergency) Chip(label: Text(l10n.directoryEmergency), visualDensity: VisualDensity.compact, backgroundColor: theme.colorScheme.errorContainer),
            if (profile.openWeekends) Chip(label: Text(l10n.directoryWeekend), visualDensity: VisualDensity.compact),
            if (profile.fieldVisits) Chip(label: Text(l10n.directoryFieldVisits), visualDensity: VisualDensity.compact),
          ]),
          if (profile.phone != null)
            TextButton.icon(
              onPressed: () => launchUrl(Uri(scheme: 'tel', path: profile.phone)).catchError((Object _) => false),
              icon: const Icon(Icons.call_outlined, size: 18),
              label: Text(profile.phone!),
            ),
        ]),
      ),
    );
  }
}
