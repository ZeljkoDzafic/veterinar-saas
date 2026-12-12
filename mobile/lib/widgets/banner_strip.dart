import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/portal_api.dart';
import '../l10n/app_localizations.dart';
import '../models/owner_extras.dart';
import '../theme/vet_tokens.dart';
import 'owner_scope.dart';

/// Promo baneri ambulante vlasnika (`GET /portal/banners`). Greška ili prazna lista ne prikazuju ništa:
/// baner nikad ne smije blokirati ostatak ekrana.
class BannerStrip extends StatefulWidget {
  const BannerStrip({super.key});

  @override
  State<BannerStrip> createState() => _BannerStripState();
}

class _BannerStripState extends State<BannerStrip> {
  Future<List<PromoBanner>>? _future;
  PortalApi? _api;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final PortalApi api = OwnerScope.of(context).api;
    if (_api != api) {
      _api = api;
      _future = api.getBanners().catchError((Object _) => const <PromoBanner>[]);
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<List<PromoBanner>>(
      future: _future,
      builder: (BuildContext context, AsyncSnapshot<List<PromoBanner>> snap) {
        final List<PromoBanner> banners = snap.data ?? const <PromoBanner>[];
        if (banners.isEmpty) return const SizedBox.shrink();
        return Column(children: <Widget>[for (final PromoBanner b in banners) BannerCard(banner: b)]);
      },
    );
  }
}

class BannerCard extends StatelessWidget {
  const BannerCard({super.key, required this.banner});

  final PromoBanner banner;

  @override
  Widget build(BuildContext context) {
    final ThemeData theme = Theme.of(context);
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Card(
      clipBehavior: Clip.antiAlias,
      color: theme.colorScheme.secondaryContainer,
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: InkWell(
        onTap: banner.linkUrl == null ? null : () => launchUrl(Uri.parse(banner.linkUrl!), mode: LaunchMode.externalApplication).catchError((Object _) => false),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
          if (banner.imageUrl != null)
            Image.network(
              banner.imageUrl!,
              height: 120,
              width: double.infinity,
              fit: BoxFit.cover,
              errorBuilder: (_, __, ___) => const SizedBox.shrink(),
            ),
          Padding(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
              Text(banner.title, style: theme.textTheme.titleMedium),
              if (banner.body != null) ...<Widget>[const SizedBox(height: 4), Text(banner.body!, style: theme.textTheme.bodyMedium)],
              if (banner.linkUrl != null) ...<Widget>[
                const SizedBox(height: VetTokens.spaceSm),
                Text(l10n.bannerOpenLink, style: theme.textTheme.labelLarge?.copyWith(color: theme.colorScheme.primary)),
              ],
            ]),
          ),
        ]),
      ),
    );
  }
}
