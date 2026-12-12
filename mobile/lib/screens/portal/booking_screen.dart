import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../models/appointment.dart';
import '../../models/owner_extras.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';

class _BookingChoices {
  const _BookingChoices(this.animals, this.services, this.practitioners);

  final List<Animal> animals;
  final List<BookableService> services;
  final List<BookablePractitioner> practitioners;
}

/// Zakazivanje termina za prijavljenog vlasnika: ljubimac, usluga, (opciono) veterinar, pa slobodni
/// termini narednih 14 dana. Ambulantu određuje server iz vlasnikovog računa, nikad klijent.
class BookingScreen extends StatefulWidget {
  const BookingScreen({super.key, this.initialAnimalId});

  final String? initialAnimalId;

  @override
  State<BookingScreen> createState() => _BookingScreenState();
}

class _BookingScreenState extends State<BookingScreen> {
  String? _animalId;
  String? _serviceId;
  String? _practitionerId;
  Future<List<BookingSlot>>? _slots;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _animalId = widget.initialAnimalId;
  }

  void _loadSlots(OwnerScope scope) {
    if (_serviceId == null) return;
    final DateTime from = DateTime.now();
    _slots = scope.api.getBookingSlots(serviceId: _serviceId!, from: from, to: from.add(const Duration(days: 14)), practitionerId: _practitionerId);
  }

  Future<void> _book(BookingSlot slot, BookableService service) async {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    final ScaffoldMessengerState messenger = ScaffoldMessenger.of(context);
    final NavigatorState nav = Navigator.of(context);
    final String? reason = await showDialog<String>(context: context, builder: (BuildContext ctx) => _ConfirmDialog(service: service, slot: slot));
    if (reason == null || !mounted) return;
    setState(() => _busy = true);
    try {
      final Appointment a = await scope.api.bookAppointment(
        animalId: _animalId!,
        serviceId: _serviceId!,
        startsAt: slot.startsAt,
        practitionerId: slot.practitionerId ?? _practitionerId,
        reason: reason,
      );
      messenger.showSnackBar(SnackBar(content: Text(a.status == 'confirmed' ? l10n.bookingConfirmed : l10n.bookingRequested)));
      nav.pop(true);
    } on PortalApiException catch (e) {
      if (e.isUnauthorized) {
        await scope.session.expire();
        return;
      }
      messenger.showSnackBar(SnackBar(content: Text(e.statusCode == 409 ? l10n.bookingSlotTaken : (e.message ?? l10n.loadFailed))));
      if (mounted) {
        setState(() {
          _busy = false;
          _loadSlots(scope); // termin je zauzet: osvježi ponudu
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final OwnerScope scope = OwnerScope.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.bookAppointment)),
      body: AsyncSection<_BookingChoices>(
        load: (PortalApi api) async {
          final List<Object> r = await Future.wait<Object>(<Future<Object>>[
            api.getAnimals(),
            api.getBookingServices(),
            api.getBookingPractitioners().catchError((Object e) {
              if (e is PortalApiException && e.isUnauthorized) throw e;
              return <BookablePractitioner>[];
            }),
          ]);
          return _BookingChoices(r[0] as List<Animal>, r[1] as List<BookableService>, r[2] as List<BookablePractitioner>);
        },
        builder: (BuildContext context, _BookingChoices c) {
          if (c.animals.isEmpty) return SilhouetteEmpty(title: l10n.petNoPets, message: l10n.petNoPetsMessage);
          if (c.services.isEmpty) return SilhouetteEmpty(title: l10n.noBookableServices, message: l10n.noBookableServicesMessage);
          final BookableService? service = c.services.where((BookableService s) => s.id == _serviceId).firstOrNull;
          return ListView(padding: const EdgeInsets.all(VetTokens.spaceMd), children: <Widget>[
            DropdownButtonFormField<String>(
              key: const Key('booking-animal'),
              initialValue: c.animals.any((Animal a) => a.id == _animalId) ? _animalId : null,
              decoration: InputDecoration(labelText: l10n.lostWhichPet),
              items: <DropdownMenuItem<String>>[for (final Animal a in c.animals) DropdownMenuItem<String>(value: a.id, child: Text(a.name))],
              onChanged: (String? v) => setState(() => _animalId = v),
            ),
            const SizedBox(height: VetTokens.spaceMd),
            DropdownButtonFormField<String>(
              key: const Key('booking-service'),
              initialValue: _serviceId,
              decoration: InputDecoration(labelText: l10n.bookingService),
              items: <DropdownMenuItem<String>>[
                for (final BookableService s in c.services)
                  DropdownMenuItem<String>(value: s.id, child: Text(s.durationMinutes == null ? s.name : '${s.name} · ${l10n.minutesShort(s.durationMinutes!)}')),
              ],
              onChanged: (String? v) => setState(() {
                _serviceId = v;
                _loadSlots(scope);
              }),
            ),
            if (c.practitioners.isNotEmpty) ...<Widget>[
              const SizedBox(height: VetTokens.spaceMd),
              DropdownButtonFormField<String?>(
                key: const Key('booking-practitioner'),
                initialValue: _practitionerId,
                decoration: InputDecoration(labelText: l10n.bookingPractitioner),
                items: <DropdownMenuItem<String?>>[
                  DropdownMenuItem<String?>(value: null, child: Text(l10n.bookingAnyPractitioner)),
                  for (final BookablePractitioner p in c.practitioners) DropdownMenuItem<String?>(value: p.id, child: Text(p.name)),
                ],
                onChanged: (String? v) => setState(() {
                  _practitionerId = v;
                  _loadSlots(scope);
                }),
              ),
            ],
            SectionTitle(l10n.bookingFreeSlots),
            if (service == null)
              Text(l10n.bookingPickService)
            else
              FutureBuilder<List<BookingSlot>>(
                future: _slots,
                builder: (BuildContext context, AsyncSnapshot<List<BookingSlot>> snap) {
                  if (snap.connectionState != ConnectionState.done) return const Padding(padding: EdgeInsets.all(VetTokens.spaceLg), child: Center(child: CircularProgressIndicator()));
                  if (snap.hasError) return LoadError(onRetry: () => setState(() => _loadSlots(scope)));
                  final List<BookingSlot> slots = snap.requireData;
                  if (slots.isEmpty) return Text(l10n.bookingNoSlots);
                  return _SlotList(slots: slots, enabled: _animalId != null && !_busy, onPick: (BookingSlot s) => _book(s, service));
                },
              ),
            if (service != null && _animalId == null) Padding(padding: const EdgeInsets.only(top: VetTokens.spaceSm), child: Text(l10n.bookingPickAnimal)),
          ]);
        },
      ),
    );
  }
}

class _SlotList extends StatelessWidget {
  const _SlotList({required this.slots, required this.enabled, required this.onPick});

  final List<BookingSlot> slots;
  final bool enabled;
  final void Function(BookingSlot) onPick;

  @override
  Widget build(BuildContext context) {
    final ThemeData theme = Theme.of(context);
    final Map<String, List<BookingSlot>> byDay = <String, List<BookingSlot>>{};
    for (final BookingSlot s in slots) {
      final DateTime? d = s.start?.toLocal();
      if (d == null) continue;
      byDay.putIfAbsent(DateFormat('yyyy-MM-dd').format(d), () => <BookingSlot>[]).add(s);
    }
    final List<String> days = byDay.keys.toList()..sort();
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
      for (final String day in days) ...<Widget>[
        Padding(padding: const EdgeInsets.only(top: VetTokens.spaceSm, bottom: 4), child: Text(fmtDate(DateTime.parse(day)), style: theme.textTheme.titleSmall)),
        Wrap(spacing: VetTokens.spaceSm, runSpacing: VetTokens.spaceSm, children: <Widget>[
          for (final BookingSlot s in byDay[day]!)
            ActionChip(
              label: Text(DateFormat('HH:mm').format(s.start!.toLocal())),
              tooltip: s.practitionerName,
              onPressed: enabled ? () => onPick(s) : null,
            ),
        ]),
      ],
    ]);
  }
}

class _ConfirmDialog extends StatefulWidget {
  const _ConfirmDialog({required this.service, required this.slot});

  final BookableService service;
  final BookingSlot slot;

  @override
  State<_ConfirmDialog> createState() => _ConfirmDialogState();
}

class _ConfirmDialogState extends State<_ConfirmDialog> {
  final TextEditingController _reason = TextEditingController();

  @override
  void dispose() {
    _reason.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final bool direct = widget.service.bookingMode == 'direct';
    return AlertDialog(
      title: Text(l10n.bookingConfirmTitle),
      content: Column(mainAxisSize: MainAxisSize.min, crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
        Text('${widget.service.name} · ${fmtDateTime(widget.slot.start)}'),
        if (widget.slot.practitionerName != null) Text(l10n.appointmentWith(widget.slot.practitionerName!)),
        const SizedBox(height: VetTokens.spaceSm),
        Text(direct ? l10n.bookingDirectNote : l10n.bookingIndirectNote, style: Theme.of(context).textTheme.bodySmall),
        const SizedBox(height: VetTokens.spaceSm),
        TextField(controller: _reason, maxLength: 1000, maxLines: 2, decoration: InputDecoration(labelText: l10n.bookingReason)),
      ]),
      actions: <Widget>[
        TextButton(onPressed: () => Navigator.of(context).pop(), child: Text(l10n.cancel)),
        FilledButton(onPressed: () => Navigator.of(context).pop(_reason.text.trim()), child: Text(l10n.bookingBook)),
      ],
    );
  }
}
