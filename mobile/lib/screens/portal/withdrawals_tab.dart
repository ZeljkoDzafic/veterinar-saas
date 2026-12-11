import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/withdrawal.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';

/// Karence (meso / mlijeko / jaja) za sva gazdinstva vlasnika. Aktivne su istaknute na vrhu, sa
/// danima do isteka; istekle ispod. Uvijek uz napomenu "pomoć, ne pravni savjet".
class WithdrawalsTab extends StatelessWidget {
  const WithdrawalsTab({super.key, this.farmId});

  /// Ako je zadano, prikazuju se samo karence tog gazdinstva.
  final String? farmId;

  @override
  Widget build(BuildContext context) {
    return AsyncSection<WithdrawalList>(
      load: (PortalApi api) => api.getWithdrawals(),
      builder: (BuildContext context, WithdrawalList list) => WithdrawalsView(list: list, farmId: farmId),
    );
  }
}

class WithdrawalsView extends StatelessWidget {
  const WithdrawalsView({super.key, required this.list, this.farmId, this.now});

  final WithdrawalList list;
  final String? farmId;
  final DateTime? now;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final DateTime t = now ?? DateTime.now();
    final List<Withdrawal> items = list.items.where((Withdrawal w) => farmId == null || w.farmId == null || w.farmId == farmId).toList();
    final List<Withdrawal> active = items.where((Withdrawal w) => w.isActiveAt(t)).toList()
      ..sort((Withdrawal a, Withdrawal b) => (a.latestUntil(t) ?? t).compareTo(b.latestUntil(t) ?? t));
    final List<Withdrawal> ended = items.where((Withdrawal w) => !w.isActiveAt(t)).toList();

    return ListView(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      children: <Widget>[
        ActiveWithdrawalsBanner(count: active.length),
        if (active.isEmpty && ended.isEmpty)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceMd),
            child: Text(l10n.withdrawalsNoneActiveMessage, style: Theme.of(context).textTheme.bodyMedium),
          ),
        if (active.isNotEmpty) SectionTitle(l10n.withdrawalActiveTitle),
        for (final Withdrawal w in active) WithdrawalCard(withdrawal: w, now: t),
        if (ended.isNotEmpty) SectionTitle(l10n.withdrawalHistory),
        for (final Withdrawal w in ended) WithdrawalCard(withdrawal: w, now: t),
        const WithdrawalDisclaimer(),
      ],
    );
  }
}

/// Traka na vrhu: broj aktivnih karenci (narandžasta) ili "nema aktivnih" (zelena).
class ActiveWithdrawalsBanner extends StatelessWidget {
  const ActiveWithdrawalsBanner({super.key, required this.count});

  final int count;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    final bool any = count > 0;
    final Color c = any ? VetTokens.withdrawalActive : VetTokens.success;
    return Container(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      decoration: BoxDecoration(color: c.withValues(alpha: 0.12), borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
      child: Row(children: <Widget>[
        Icon(any ? Icons.hourglass_top_rounded : Icons.check_circle_outline_rounded, color: c),
        const SizedBox(width: VetTokens.spaceSm),
        Expanded(
          child: Text(any ? l10n.withdrawalsActiveBanner(count) : l10n.withdrawalsNoneActive, style: theme.textTheme.titleSmall?.copyWith(color: c)),
        ),
      ]),
    );
  }
}
