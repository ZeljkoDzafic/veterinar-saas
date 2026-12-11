import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/owner_feed.dart';
import '../../theme/vet_tokens.dart';
import '../../util/labels.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';

/// Podsjetnici: vakcinacije i dehelmintizacije ljubimaca, rokovi stada i očekivana teljenja,
/// kao kalendarske trake poredane po roku. Prošli rokovi su crveni.
class RemindersTab extends StatelessWidget {
  const RemindersTab({super.key, this.days = 60});

  final int days;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<Reminder>>(
      load: (PortalApi api) => api.getReminders(days: days),
      builder: (BuildContext context, List<Reminder> items) {
        if (items.isEmpty) return SilhouetteEmpty(title: l10n.noReminders, message: l10n.noRemindersMessage);
        final DateTime now = DateTime.now();
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: items.length,
          itemBuilder: (BuildContext context, int i) {
            final Reminder r = items[i];
            final int? d = r.daysUntil(now);
            final bool overdue = r.overdue || (d != null && d < 0);
            final String? when = d == null ? null : (d < 0 ? l10n.overdueDays(-d) : (d == 0 ? l10n.dueTodayLabel : l10n.dueInDays(d)));
            return DateRibbon(
              date: r.dueAt,
              title: reminderKindLabel(l10n, r.kind),
              subtitle: <String?>[r.subject, r.title].whereType<String>().join(' · '),
              trailing: when,
              accent: overdue ? VetTokens.error : (d != null && d <= 7 ? VetTokens.withdrawalActive : null),
            );
          },
        );
      },
    );
  }
}
