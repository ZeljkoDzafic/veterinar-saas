import 'dart:convert';
import 'dart:typed_data';

import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/appointment.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../util/labels.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';
import '../../widgets/vet_widgets.dart';

/// Termini vlasnika: predstojeći i prošli, otkazivanje (uz razlog) i izvoz u kalendar (ICS).
class AppointmentsTab extends StatefulWidget {
  const AppointmentsTab({super.key});

  @override
  State<AppointmentsTab> createState() => _AppointmentsTabState();
}

class _AppointmentsTabState extends State<AppointmentsTab> {
  int _version = 0;

  void _snack(String text) => ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  Future<void> _cancel(Appointment a) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final String? reasonText = await showDialog<String>(context: context, builder: (BuildContext ctx) => const _CancelDialog());
    if (reasonText == null || !mounted) return;
    try {
      await scope.api.cancelAppointment(a.id, reason: reasonText.isEmpty ? null : reasonText);
      if (!mounted) return;
      _snack(l10n.appointmentCancelled);
      setState(() => _version++);
    } on PortalApiException catch (e) {
      if (!mounted) return;
      if (e.isUnauthorized) {
        await scope.session.expire();
      } else {
        _snack(e.statusCode == 422 ? (e.message ?? l10n.cannotCancelAppointment) : l10n.loadFailed);
      }
    }
  }

  Future<void> _ics(Appointment a) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    try {
      final String ics = await scope.api.getAppointmentIcs(a.id);
      await scope.opener.open('termin-${a.id}.ics', Uint8List.fromList(utf8.encode(ics)), mimeType: 'text/calendar');
    } catch (_) {
      if (mounted) _snack(l10n.calendarFailed);
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<Appointment>>(
      key: ValueKey<int>(_version),
      load: (PortalApi api) => api.getAppointments(),
      builder: (BuildContext context, List<Appointment> all) {
        if (all.isEmpty) {
          return SilhouetteEmpty(title: l10n.noAppointments, message: l10n.appointmentsEmptyMessage);
        }
        final DateTime now = DateTime.now();
        final List<Appointment> upcoming = all.where((Appointment a) => a.isUpcoming(now)).toList()
          ..sort((Appointment a, Appointment b) => a.startsAt!.compareTo(b.startsAt!));
        final List<Appointment> past = all.where((Appointment a) => !a.isUpcoming(now)).toList();
        return ListView(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          children: <Widget>[
            if (upcoming.isNotEmpty) ...<Widget>[
              Text(l10n.upcoming, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: VetTokens.spaceSm),
              for (final Appointment a in upcoming) _tile(l10n, a, now, actions: true),
            ],
            if (past.isNotEmpty) ...<Widget>[
              const SizedBox(height: VetTokens.spaceMd),
              Text(l10n.past, style: Theme.of(context).textTheme.titleMedium),
              const SizedBox(height: VetTokens.spaceSm),
              for (final Appointment a in past) _tile(l10n, a, now, actions: false),
            ],
          ],
        );
      },
    );
  }

  Widget _tile(AppLocalizations l10n, Appointment a, DateTime now, {required bool actions}) {
    final ThemeData theme = Theme.of(context);
    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
          Row(children: <Widget>[
            Expanded(child: Text(fmtDateTime(a.startsAt), style: theme.textTheme.titleMedium)),
            StatusBadge(label: appointmentStatusLabel(l10n, a.status), status: a.status),
          ]),
          const SizedBox(height: 4),
          Text(<String?>[a.service, a.animal].whereType<String>().join(' · '), style: theme.textTheme.bodyLarge),
          if (a.practitioner != null) Text(l10n.appointmentWith(a.practitioner!), style: theme.textTheme.bodySmall),
          if (actions && a.status != 'cancelled')
            Wrap(spacing: VetTokens.spaceSm, children: <Widget>[
              TextButton.icon(onPressed: () => _ics(a), icon: const Icon(Icons.event_available_outlined, size: 18), label: Text(l10n.addToCalendar)),
              if (a.canCancel(now))
                TextButton.icon(
                  onPressed: () => _cancel(a),
                  icon: const Icon(Icons.event_busy_outlined, size: 18),
                  label: Text(l10n.cancelAppointment),
                  style: TextButton.styleFrom(foregroundColor: theme.colorScheme.error),
                ),
            ]),
        ]),
      ),
    );
  }
}

/// Dijalog za otkazivanje: vlasnik kontrolera je sam dijalog (nema ručnog dispose-a nakon zatvaranja).
/// Vraća razlog (moze biti prazan) ili `null` kad vlasnik zadrži termin.
class _CancelDialog extends StatefulWidget {
  const _CancelDialog();

  @override
  State<_CancelDialog> createState() => _CancelDialogState();
}

class _CancelDialogState extends State<_CancelDialog> {
  final TextEditingController _reason = TextEditingController();

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AlertDialog(
      title: Text(l10n.cancelAppointment),
      content: Column(mainAxisSize: MainAxisSize.min, children: <Widget>[
        Text(l10n.confirmCancel),
        const SizedBox(height: VetTokens.spaceMd),
        TextField(controller: _reason, decoration: InputDecoration(labelText: l10n.cancellationReason), maxLength: 200),
      ]),
      actions: <Widget>[
        TextButton(onPressed: () => Navigator.of(context).pop(), child: Text(l10n.keepAppointment)),
        FilledButton(onPressed: () => Navigator.of(context).pop(_reason.text.trim()), child: Text(l10n.cancelAppointment)),
      ],
    );
  }
}
