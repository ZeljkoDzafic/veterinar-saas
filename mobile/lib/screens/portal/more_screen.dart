import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/banner_strip.dart';
import 'owner_home_screen.dart';
import 'booking_screen.dart';
import 'deposits_screen.dart';
import 'favorites_screen.dart';
import 'lost_pets_screen.dart';

/// "Više": ponude ambulante (baneri), zakazivanje, omiljeno i izgubljeni ljubimci.
class MoreScreen extends StatelessWidget {
  const MoreScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    Widget tile(IconData icon, String title, String subtitle, Widget screen) => Card(
          margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
          child: ListTile(
            leading: Icon(icon, color: Theme.of(context).colorScheme.primary),
            title: Text(title),
            subtitle: Text(subtitle),
            trailing: const Icon(Icons.chevron_right_rounded),
            onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (BuildContext _) => OwnerScopeBridge(from: context, child: screen))),
          ),
        );
    return Scaffold(
      appBar: AppBar(title: Text(l10n.moreTitle)),
      body: ListView(padding: const EdgeInsets.all(VetTokens.spaceMd), children: <Widget>[
        const BannerStrip(),
        tile(Icons.event_available_rounded, l10n.bookAppointment, l10n.moreBookingHint, const BookingScreen()),
        tile(Icons.favorite_border_rounded, l10n.favorites, l10n.moreFavoritesHint, const FavoritesScreen()),
        tile(Icons.campaign_outlined, l10n.lostPets, l10n.moreLostHint, const LostPetsScreen()),
        tile(Icons.payments_outlined, l10n.depositsPackages, l10n.depositsPackagesHint, const DepositsScreen()),
      ]),
    );
  }
}
