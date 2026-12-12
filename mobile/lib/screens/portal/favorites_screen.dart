import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/owner_extras.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';

/// Omiljene ambulante i veterinari. Veterinar se bira iz ambulante vlasnika; ambulanta se dodaje po
/// njenom nazivu u adresi (slug) iz javnog direktorija.
class FavoritesScreen extends StatefulWidget {
  const FavoritesScreen({super.key});

  @override
  State<FavoritesScreen> createState() => _FavoritesScreenState();
}

class _FavoritesScreenState extends State<FavoritesScreen> {
  int _version = 0;

  void _snack(String text) {
    final ScaffoldMessengerState m = ScaffoldMessenger.of(context);
    m.hideCurrentSnackBar(); // novija poruka zamjenjuje staru umjesto da čeka u redu
    m.showSnackBar(SnackBar(content: Text(text)));
  }

  Future<void> _guard(Future<void> Function() action, String okText, {String? notFoundText}) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    try {
      await action();
      if (!mounted) return;
      _snack(okText);
      setState(() => _version++);
    } on PortalApiException catch (e) {
      if (!mounted) return;
      if (e.isUnauthorized) {
        await scope.session.expire();
      } else {
        _snack(e.isNotFound && notFoundText != null ? notFoundText : l10n.loadFailed);
      }
    }
  }

  Future<void> _addPractice() async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final PortalApi api = OwnerScope.of(context).api;
    final String? slug = await showDialog<String>(context: context, builder: (BuildContext ctx) => const _SlugDialog());
    if (slug == null || slug.isEmpty || !mounted) return;
    await _guard(() => api.addFavorite(practiceSlug: slug), l10n.favoriteAdded, notFoundText: l10n.favoriteNotFound);
  }

  Future<void> _addPractitioner() async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final PortalApi api = OwnerScope.of(context).api;
    List<BookablePractitioner> vets;
    try {
      vets = await api.getBookingPractitioners();
    } catch (_) {
      if (mounted) _snack(l10n.loadFailed);
      return;
    }
    if (!mounted) return;
    final BookablePractitioner? picked = await showModalBottomSheet<BookablePractitioner>(
      context: context,
      showDragHandle: true,
      builder: (BuildContext ctx) => SafeArea(
        child: vets.isEmpty
            ? Padding(padding: const EdgeInsets.all(VetTokens.spaceLg), child: Text(l10n.noPractitioners))
            : ListView(shrinkWrap: true, children: <Widget>[
                for (final BookablePractitioner v in vets)
                  ListTile(
                    leading: const Icon(Icons.medical_services_outlined),
                    title: Text(v.name),
                    subtitle: v.title == null ? null : Text(v.title!),
                    onTap: () => Navigator.of(ctx).pop(v),
                  ),
              ]),
      ),
    );
    if (picked == null || !mounted) return;
    await _guard(() => api.addFavorite(practitionerId: picked.id), l10n.favoriteAdded, notFoundText: l10n.favoriteNotFound);
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final PortalApi api = OwnerScope.of(context).api;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.favorites)),
      body: AsyncSection<List<Favorite>>(
        key: ValueKey<int>(_version),
        load: (PortalApi a) => a.getFavorites(),
        builder: (BuildContext context, List<Favorite> items) {
          final List<Favorite> practices = items.where((Favorite f) => !f.isPractitioner).toList();
          final List<Favorite> vets = items.where((Favorite f) => f.isPractitioner).toList();
          return ListView(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            children: <Widget>[
              Wrap(spacing: VetTokens.spaceSm, runSpacing: VetTokens.spaceSm, children: <Widget>[
                FilledButton.tonalIcon(onPressed: _addPractice, icon: const Icon(Icons.add_business_outlined), label: Text(l10n.addFavoritePractice)),
                FilledButton.tonalIcon(onPressed: _addPractitioner, icon: const Icon(Icons.person_add_alt_outlined), label: Text(l10n.addFavoritePractitioner)),
              ]),
              if (items.isEmpty) SizedBox(height: 320, child: SilhouetteEmpty(title: l10n.noFavorites, message: l10n.noFavoritesMessage)),
              if (practices.isNotEmpty) SectionTitle(l10n.favoritePractices),
              for (final Favorite f in practices)
                _tile(l10n, f, Icons.local_hospital_outlined, f.practiceName ?? '', <String?>[f.city, f.phone].whereType<String>().join(' · '), api),
              if (vets.isNotEmpty) SectionTitle(l10n.favoritePractitioners),
              for (final Favorite f in vets)
                _tile(l10n, f, Icons.medical_services_outlined, f.practitionerName ?? '', <String?>[f.practitionerTitle, f.practiceName].whereType<String>().join(' · '), api),
            ],
          );
        },
      ),
    );
  }

  Widget _tile(AppLocalizations l10n, Favorite f, IconData icon, String title, String subtitle, PortalApi api) {
    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: ListTile(
        leading: Icon(icon),
        title: Text(title),
        subtitle: subtitle.isEmpty ? null : Text(subtitle),
        trailing: IconButton(
          tooltip: l10n.removeFavorite,
          icon: const Icon(Icons.favorite_rounded),
          color: Theme.of(context).colorScheme.tertiary,
          onPressed: () => _guard(() => api.removeFavorite(f.id), l10n.favoriteRemoved),
        ),
      ),
    );
  }
}

class _SlugDialog extends StatefulWidget {
  const _SlugDialog();

  @override
  State<_SlugDialog> createState() => _SlugDialogState();
}

class _SlugDialogState extends State<_SlugDialog> {
  final TextEditingController _slug = TextEditingController();

  @override
  void dispose() {
    _slug.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(l10n.addFavoritePractice),
      content: TextField(controller: _slug, autofocus: true, decoration: InputDecoration(labelText: l10n.practiceSlugLabel, helperText: l10n.practiceSlugHint)),
      actions: <Widget>[
        TextButton(onPressed: () => Navigator.of(context).pop(), child: Text(l10n.cancel)),
        FilledButton(onPressed: () => Navigator.of(context).pop(_slug.text.trim().toLowerCase()), child: Text(l10n.save)),
      ],
    );
  }
}
