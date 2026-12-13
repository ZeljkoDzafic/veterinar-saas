import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/deposit_package.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';

/// Depoziti za termine i unaprijed plaćeni paketi (E-02), samo čitanje. Uplatu i stanje vodi ambulanta; kad funkcija
/// nije uključena za ambulantu, server odgovara 404 i prikazuje se poruka umjesto greške.
class DepositsScreen extends StatelessWidget {
  const DepositsScreen({super.key});

  static String depositStatusLabel(AppLocalizations l, String status) => switch (status) {
        'pending' => l.depositStatusPending,
        'paid' => l.depositStatusPaid,
        'applied' => l.depositStatusApplied,
        'refund_pending' => l.depositStatusRefundPending,
        'refunded' => l.depositStatusRefunded,
        'forfeited' => l.depositStatusForfeited,
        'expired' => l.depositStatusExpired,
        'cancelled' => l.depositStatusCancelled,
        _ => status,
      };

  static String packageStatusLabel(AppLocalizations l, String status) => switch (status) {
        'pending_payment' => l.packageStatusPendingPayment,
        'active' => l.packageStatusActive,
        'exhausted' => l.packageStatusExhausted,
        'expired' => l.packageStatusExpired,
        'refunded' => l.packageStatusRefunded,
        'cancelled' => l.packageStatusCancelled,
        _ => status,
      };

  static Future<_DepositsData> _load(PortalApi api) async {
    try {
      final List<AppointmentDeposit> deposits = await api.getDeposits();
      final List<OwnerPackage> packages = await api.getPackages();
      return _DepositsData(deposits, packages);
    } on PortalApiException catch (e) {
      if (e.isNotFound) return const _DepositsData.unavailable(); // funkcija nije uključena za ambulantu
      rethrow;
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.depositsPackages)),
      body: AsyncSection<_DepositsData>(
        load: _load,
        builder: (BuildContext context, _DepositsData data) {
          if (!data.available) return SilhouetteEmpty(title: l10n.depositsPackages, message: l10n.depositsUnavailable);
          return ListView(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            children: <Widget>[
              SectionTitle(l10n.depositsSection),
              if (data.deposits.isEmpty) Padding(padding: const EdgeInsets.all(VetTokens.spaceMd), child: Text(l10n.noDeposits)),
              for (final AppointmentDeposit d in data.deposits) _depositCard(context, l10n, d),
              SectionTitle(l10n.packagesSection),
              if (data.packages.isEmpty) Padding(padding: const EdgeInsets.all(VetTokens.spaceMd), child: Text(l10n.noPackages)),
              for (final OwnerPackage p in data.packages) _packageCard(context, l10n, p),
            ],
          );
        },
      ),
    );
  }

  Widget _depositCard(BuildContext context, AppLocalizations l10n, AppointmentDeposit d) {
    final List<String> lines = <String>[
      if (d.service != null) d.service!,
      if (d.startsAt != null) fmtDateTime(d.startsAt),
      if (d.isPending && d.dueAt != null) l10n.depositPayUntil(fmtDateTime(d.dueAt)),
      if (d.isPending && d.payAtReception) l10n.depositPayAtReception,
    ];
    return Card(
      key: ValueKey<String>('deposit-${d.id}'),
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: ListTile(
        leading: const Icon(Icons.payments_outlined),
        title: Text('${d.amount} ${d.currency}'),
        subtitle: Text(lines.join('\n')),
        isThreeLine: lines.length > 1,
        trailing: Text(depositStatusLabel(l10n, d.status), style: Theme.of(context).textTheme.labelMedium),
      ),
    );
  }

  Widget _packageCard(BuildContext context, AppLocalizations l10n, OwnerPackage p) {
    final List<String> lines = <String>[
      l10n.packageSessions(p.sessionsUsed, p.sessionsTotal, p.sessionsLeft),
      if (p.expiresAt != null) l10n.packageExpiresOn(fmtDate(p.expiresAt)),
    ];
    return Card(
      key: ValueKey<String>('package-${p.id}'),
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: ListTile(
        leading: const Icon(Icons.confirmation_number_outlined),
        title: Text(p.name),
        subtitle: Text(lines.join('\n')),
        isThreeLine: lines.length > 1,
        trailing: Text(packageStatusLabel(l10n, p.status), style: Theme.of(context).textTheme.labelMedium),
      ),
    );
  }
}

class _DepositsData {
  const _DepositsData(this.deposits, this.packages) : available = true;

  /// Server odgovara 404 dok funkcija nije uključena za ambulantu.
  const _DepositsData.unavailable()
      : deposits = const <AppointmentDeposit>[],
        packages = const <OwnerPackage>[],
        available = false;

  final List<AppointmentDeposit> deposits;
  final List<OwnerPackage> packages;
  final bool available;
}
