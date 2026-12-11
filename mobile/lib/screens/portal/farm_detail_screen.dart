import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/farm.dart';
import '../../models/withdrawal.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../util/labels.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'withdrawals_tab.dart';

/// Jedno gazdinstvo: karence (prvo), grla, zdravlje stada, reprodukcija.
class FarmDetailScreen extends StatelessWidget {
  const FarmDetailScreen({super.key, required this.farm});

  final Farm farm;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return DefaultTabController(
      length: 4,
      child: Scaffold(
        appBar: AppBar(
          title: Text(farm.name),
          bottom: TabBar(isScrollable: true, tabAlignment: TabAlignment.start, tabs: <Widget>[
            Tab(text: l10n.tabWithdrawals),
            Tab(text: l10n.herdAnimalsTitle),
            Tab(text: l10n.healthEventsTitle),
            Tab(text: l10n.reproductionTitle),
          ]),
        ),
        body: TabBarView(children: <Widget>[
          AsyncSection<WithdrawalList>(
            load: (PortalApi api) => api.getWithdrawals(),
            builder: (BuildContext context, WithdrawalList list) => WithdrawalsView(list: list, farmId: farm.id),
          ),
          _HerdAnimals(farmId: farm.id),
          _HealthEvents(farmId: farm.id),
          _ReproEvents(farmId: farm.id),
        ]),
      ),
    );
  }
}

class _HerdAnimals extends StatelessWidget {
  const _HerdAnimals({required this.farmId});

  final String farmId;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return AsyncSection<List<HerdAnimal>>(
      load: (PortalApi api) => api.getFarmAnimals(farmId),
      builder: (BuildContext context, List<HerdAnimal> rows) {
        if (rows.isEmpty) return SilhouetteEmpty(title: l10n.noHerdAnimals, message: l10n.noFarmsMessage);
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: rows.length,
          itemBuilder: (BuildContext context, int i) {
            final HerdAnimal a = rows[i];
            return Card(
              margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
              child: ListTile(
                leading: CircleAvatar(backgroundColor: theme.colorScheme.secondaryContainer, child: Icon(Icons.sell_outlined, color: theme.colorScheme.secondary)),
                title: Text('${l10n.earTag} ${a.earTag}'),
                subtitle: Text(<String?>[a.species, a.herd, if (a.sex != null) sexLabel(l10n, a.sex), if (a.birthDate != null) fmtDate(a.birthDate), a.location]
                    .whereType<String>()
                    .where((String e) => e.isNotEmpty)
                    .join(' · ')),
                trailing: a.status == null ? null : Text(a.status!, style: theme.textTheme.labelSmall),
              ),
            );
          },
        );
      },
    );
  }
}

class _HealthEvents extends StatelessWidget {
  const _HealthEvents({required this.farmId});

  final String farmId;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<HerdHealthEvent>>(
      load: (PortalApi api) => api.getHealthEvents(farmId),
      builder: (BuildContext context, List<HerdHealthEvent> rows) {
        if (rows.isEmpty) return SilhouetteEmpty(title: l10n.noHealthEvents, message: l10n.noFarmsMessage);
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: rows.length,
          itemBuilder: (BuildContext context, int i) {
            final HerdHealthEvent e = rows[i];
            return DateRibbon(
              date: e.performedAt,
              title: e.title ?? healthEventLabel(l10n, e.type),
              subtitle: <String?>[
                healthEventLabel(l10n, e.type),
                e.productName,
                e.herd,
                if (e.earTag != null) '${l10n.earTag} ${e.earTag}',
                if (e.performedBy != null) l10n.performedBy(e.performedBy!),
                e.report,
              ].whereType<String>().where((String s) => s.isNotEmpty).join(' · '),
              trailing: e.nextDueAt == null ? null : l10n.nextDueOn(fmtDate(e.nextDueAt)),
            );
          },
        );
      },
    );
  }
}

class _ReproEvents extends StatelessWidget {
  const _ReproEvents({required this.farmId});

  final String farmId;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<ReproductiveEvent>>(
      load: (PortalApi api) => api.getReproductiveEvents(farmId),
      builder: (BuildContext context, List<ReproductiveEvent> rows) {
        if (rows.isEmpty) return SilhouetteEmpty(title: l10n.noReproEvents, message: l10n.noFarmsMessage);
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: rows.length,
          itemBuilder: (BuildContext context, int i) {
            final ReproductiveEvent e = rows[i];
            return DateRibbon(
              date: e.eventDate,
              title: '${reproEventLabel(l10n, e.type)}${e.earTag == null ? '' : ' · ${l10n.earTag} ${e.earTag}'}',
              subtitle: <String?>[
                if (e.outcome != null) l10n.outcomeLabel(e.outcome!),
                if (e.sireInfo != null) l10n.sireLabel(e.sireInfo!),
                e.notes,
              ].whereType<String>().join(' · '),
              trailing: e.expectedCalvingDate == null ? null : l10n.expectedCalving(fmtDate(e.expectedCalvingDate)),
            );
          },
        );
      },
    );
  }
}
