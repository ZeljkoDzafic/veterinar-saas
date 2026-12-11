import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/owner_feed.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';
import 'owner_home_screen.dart';
import 'sample_detail_screen.dart';

/// In-app lista obavještenja (npr. "Nalaz je spreman"). Dodir označava pročitano i otvara uzorak.
class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final Set<String> _readNow = <String>{};

  Future<void> _open(OwnerNotification n) async {
    final OwnerScope scope = OwnerScope.of(context);
    if (!n.isRead && !_readNow.contains(n.id)) {
      setState(() => _readNow.add(n.id));
      try {
        await scope.api.markNotificationRead(n.id);
      } catch (_) {
        if (mounted) setState(() => _readNow.remove(n.id));
      }
    }
    if (n.sampleId != null && mounted) {
      await Navigator.of(context).push(MaterialPageRoute<void>(
        builder: (BuildContext _) => OwnerScopeBridge(from: context, child: SampleDetailScreen(sampleId: n.sampleId!)),
      ));
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.notifications)),
      body: AsyncSection<List<OwnerNotification>>(
        load: (PortalApi api) => api.getNotifications(),
        builder: (BuildContext context, List<OwnerNotification> items) {
          if (items.isEmpty) return SilhouetteEmpty(title: l10n.noNotifications, message: l10n.noNotificationsMessage);
          return ListView.builder(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            itemCount: items.length,
            itemBuilder: (BuildContext context, int i) {
              final OwnerNotification n = items[i];
              final bool read = n.isRead || _readNow.contains(n.id);
              return Card(
                margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
                color: read ? null : theme.colorScheme.primaryContainer.withValues(alpha: 0.4),
                child: ListTile(
                  leading: Icon(read ? Icons.notifications_none_rounded : Icons.notifications_active_rounded, color: theme.colorScheme.primary),
                  title: Text(n.title ?? '', style: TextStyle(fontWeight: read ? FontWeight.w500 : FontWeight.w800)),
                  subtitle: Text(<String?>[n.body, fmtDateTime(n.createdAt)].whereType<String>().join('\n')),
                  isThreeLine: n.body != null,
                  onTap: () => _open(n),
                ),
              );
            },
          );
        },
      ),
    );
  }
}
