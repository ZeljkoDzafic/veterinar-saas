import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../models/farm.dart';
import '../../models/withdrawal.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/animal_silhouette.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'farm_detail_screen.dart';
import 'owner_home_screen.dart';
import 'withdrawals_tab.dart';

class _FarmsData {
  const _FarmsData(this.farms, this.withdrawals);

  final List<Farm> farms;
  final WithdrawalList withdrawals;
}

/// Gazdinstva sa stadima; na vrhu traka sa brojem aktivnih karenci (karence su glavna briga stočara).
class FarmsTab extends StatelessWidget {
  const FarmsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return AsyncSection<_FarmsData>(
      load: (PortalApi api) async {
        final List<Object> r = await Future.wait<Object>(<Future<Object>>[api.getFarms(), api.getWithdrawals(activeOnly: true)]);
        return _FarmsData(r[0] as List<Farm>, r[1] as WithdrawalList);
      },
      builder: (BuildContext context, _FarmsData data) {
        if (data.farms.isEmpty) {
          return SilhouetteEmpty(title: l10n.noFarms, message: l10n.noFarmsMessage, kind: PetSilhouette.cow);
        }
        final DateTime now = DateTime.now();
        final int active = data.withdrawals.items.where((Withdrawal w) => w.isActiveAt(now)).length;
        return ListView(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          children: <Widget>[
            if (active > 0)
              InkWell(
                borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
                onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
                  builder: (BuildContext _) => OwnerScopeBridge(
                    from: context,
                    child: Scaffold(appBar: AppBar(title: Text(l10n.tabWithdrawals)), body: const WithdrawalsTab()),
                  ),
                )),
                child: ActiveWithdrawalsBanner(count: active),
              ),
            const SizedBox(height: VetTokens.spaceSm),
            for (final Farm f in data.farms)
              Card(
                margin: const EdgeInsets.only(bottom: VetTokens.spaceMd),
                child: InkWell(
                  borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
                  onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
                    builder: (BuildContext _) => OwnerScopeBridge(from: context, child: FarmDetailScreen(farm: f)),
                  )),
                  child: Padding(
                    padding: const EdgeInsets.all(VetTokens.spaceMd),
                    child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
                      Row(children: <Widget>[
                        const AnimalSilhouette(kind: PetSilhouette.cow, size: 40),
                        const SizedBox(width: VetTokens.spaceMd),
                        Expanded(
                          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
                            Text(f.name, style: theme.textTheme.titleMedium),
                            if (<String?>[f.address, f.city].whereType<String>().isNotEmpty)
                              Text(<String?>[f.address, f.city].whereType<String>().join(', '), style: theme.textTheme.bodySmall),
                          ]),
                        ),
                        const Icon(Icons.chevron_right_rounded),
                      ]),
                      if (f.herds.isNotEmpty) ...<Widget>[
                        const SizedBox(height: VetTokens.spaceSm),
                        Wrap(spacing: VetTokens.spaceSm, runSpacing: 4, children: <Widget>[
                          for (final Herd h in f.herds)
                            Chip(
                              label: Text('${h.name}${h.species == null ? '' : ' · ${h.species}'}${h.headCount == null ? '' : ' · ${l10n.headCountLabel(h.headCount!)}'}'),
                              visualDensity: VisualDensity.compact,
                            ),
                        ]),
                      ],
                    ]),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }
}
