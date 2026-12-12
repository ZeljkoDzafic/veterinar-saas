import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/owner_feed.dart';
import '../../push/push_registration.dart';
import '../../session/portal_session.dart';
import '../../util/file_opener.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';
import 'appointments_tab.dart';
import 'documents_tab.dart';
import 'farms_tab.dart';
import 'more_screen.dart';
import 'notifications_screen.dart';
import 'pets_tab.dart';
import 'reminders_tab.dart';
import 'samples_tab.dart';
import 'settings_screen.dart';
import 'withdrawals_tab.dart';

/// Početni ekran prijavljenog vlasnika. Tabovi se prilagođavaju TIPU vlasnika koji se izvodi iz
/// podataka: stočar (gazdinstva + karence), vlasnik ljubimaca (ID kartice + termini), ili oba.
class OwnerHomeScreen extends StatefulWidget {
  const OwnerHomeScreen({super.key, required this.session, required this.opener, required this.push});

  final PortalSession session;
  final FileOpener opener;
  final PushRegistrar push;

  @override
  State<OwnerHomeScreen> createState() => _OwnerHomeScreenState();
}

class _OwnerHomeScreenState extends State<OwnerHomeScreen> {
  @override
  void initState() {
    super.initState();
    // Registracija uređaja za push: no-op dok je iza flaga / bez tokena; greške se ne prikazuju.
    final PortalApi? api = widget.session.api;
    if (api != null) {
      widget.push.register(api).then<void>((_) {}).catchError((Object _) {});
    }
  }

  @override
  Widget build(BuildContext context) {
    final PortalApi api = widget.session.api!;
    return OwnerScope(
      api: api,
      session: widget.session,
      opener: widget.opener,
      push: widget.push,
      child: const _KindLoader(),
    );
  }
}

class _Counts {
  const _Counts(this.animals, this.farms);

  final int animals;
  final int farms;
}

class _KindLoader extends StatelessWidget {
  const _KindLoader();

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<_Counts>(
      load: (PortalApi api) async {
        // Gazdinstva mogu biti nedostupna (npr. stariji server): to nije razlog da ljubimci ne rade.
        final List<Object> r = await Future.wait<Object>(<Future<Object>>[
          api.getAnimals().then<Object>((List<Object?> v) => v.length),
          api.getFarms().then<Object>((List<Object?> v) => v.length).catchError((Object e) {
            if (e is PortalApiException && e.isUnauthorized) throw e;
            return 0;
          }),
        ]);
        return _Counts(r[0] as int, r[1] as int);
      },
      builder: (BuildContext context, _Counts counts) {
        final OwnerKind kind = ownerKindFor(animalCount: counts.animals, farmCount: counts.farms);
        return OwnerTabs(kind: kind, title: _title(context, l10n));
      },
    );
  }

  String _title(BuildContext context, AppLocalizations l10n) {
    final String? name = OwnerScope.of(context).session.owner?.name;
    return name == null || name.isEmpty ? l10n.tabPortal : l10n.greeting(name);
  }
}

/// Raspored tabova po tipu vlasnika (izdvojeno radi testa).
List<OwnerTabSpec> tabsFor(OwnerKind kind, AppLocalizations l10n) {
  final OwnerTabSpec pets = OwnerTabSpec(l10n.tabPets, Icons.pets_rounded, (_) => const PetsTab());
  final OwnerTabSpec farms = OwnerTabSpec(l10n.tabFarms, Icons.agriculture_rounded, (_) => const FarmsTab());
  final OwnerTabSpec withdrawals = OwnerTabSpec(l10n.tabWithdrawals, Icons.hourglass_top_rounded, (_) => const WithdrawalsTab());
  final OwnerTabSpec appointments = OwnerTabSpec(l10n.tabAppointments, Icons.event_rounded, (_) => const AppointmentsTab());
  final OwnerTabSpec samples = OwnerTabSpec(l10n.tabSamples, Icons.science_outlined, (_) => const SamplesTab());
  final OwnerTabSpec reminders = OwnerTabSpec(l10n.tabReminders, Icons.notifications_active_outlined, (_) => const RemindersTab());
  final OwnerTabSpec documents = OwnerTabSpec(l10n.tabDocuments, Icons.description_outlined, (_) => const DocumentsTab());

  switch (kind) {
    case OwnerKind.pet:
      return <OwnerTabSpec>[pets, appointments, samples, reminders, documents];
    case OwnerKind.farmer:
      return <OwnerTabSpec>[farms, withdrawals, samples, reminders, appointments, documents];
    case OwnerKind.both:
      return <OwnerTabSpec>[pets, farms, withdrawals, appointments, samples, reminders, documents];
    case OwnerKind.empty:
      return <OwnerTabSpec>[appointments, samples, reminders, documents];
  }
}

class OwnerTabSpec {
  const OwnerTabSpec(this.label, this.icon, this.builder);

  final String label;
  final IconData icon;
  final WidgetBuilder builder;
}

class OwnerTabs extends StatelessWidget {
  const OwnerTabs({super.key, required this.kind, required this.title});

  final OwnerKind kind;
  final String title;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final List<OwnerTabSpec> tabs = tabsFor(kind, l10n);

    return DefaultTabController(
      length: tabs.length,
      child: Scaffold(
        appBar: AppBar(
          title: Text(title),
          actions: <Widget>[
            IconButton(
              icon: const Icon(Icons.apps_rounded),
              tooltip: l10n.moreTitle,
              onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(
                builder: (BuildContext _) => OwnerScopeBridge(from: context, child: const MoreScreen()),
              )),
            ),
            const NotificationBell(),
            IconButton(
              icon: const Icon(Icons.settings_outlined),
              tooltip: l10n.settings,
              onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(
                builder: (BuildContext _) => OwnerScopeBridge(from: context, child: const OwnerSettingsScreen()),
              )),
            ),
          ],
          bottom: TabBar(
            isScrollable: true,
            tabAlignment: TabAlignment.start,
            tabs: <Widget>[for (final OwnerTabSpec t in tabs) Tab(text: t.label, icon: Icon(t.icon, size: 20))],
          ),
        ),
        body: kind == OwnerKind.empty
            ? Column(children: <Widget>[
                SizedBox(height: 180, child: SilhouetteEmpty(title: l10n.emptyPortalTitle, message: l10n.emptyPortalMessage)),
                Expanded(child: TabBarView(children: <Widget>[for (final OwnerTabSpec t in tabs) t.builder(context)])),
              ])
            : TabBarView(children: <Widget>[for (final OwnerTabSpec t in tabs) t.builder(context)]),
      ),
    );
  }
}

/// Nove rute (Navigator) nisu ispod OwnerScope-a početnog ekrana; ovo ga ponovo postavlja.
class OwnerScopeBridge extends StatelessWidget {
  const OwnerScopeBridge({super.key, required this.from, required this.child});

  final BuildContext from;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final OwnerScope s = OwnerScope.of(from);
    return OwnerScope(api: s.api, session: s.session, opener: s.opener, push: s.push, child: child);
  }
}

/// Zvonce sa brojem nepročitanih obavještenja.
class NotificationBell extends StatefulWidget {
  const NotificationBell({super.key});

  @override
  State<NotificationBell> createState() => _NotificationBellState();
}

class _NotificationBellState extends State<NotificationBell> {
  Future<int>? _unread;
  PortalApi? _api;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final PortalApi api = OwnerScope.of(context).api;
    if (_api != api) {
      _api = api;
      _refresh();
    }
  }

  void _refresh() {
    _unread = _api!.getNotifications().then((List<OwnerNotification> l) => l.where((OwnerNotification n) => !n.isRead).length).catchError((Object _) => 0);
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return FutureBuilder<int>(
      future: _unread,
      builder: (BuildContext context, AsyncSnapshot<int> snap) {
        final int n = snap.data ?? 0;
        return IconButton(
          tooltip: n > 0 ? '${l10n.notifications}, ${l10n.unreadCount(n)}' : l10n.notifications,
          icon: Badge(isLabelVisible: n > 0, label: Text('$n'), child: const Icon(Icons.notifications_outlined)),
          onPressed: () async {
            await Navigator.of(context).push(MaterialPageRoute<void>(
              builder: (BuildContext _) => OwnerScopeBridge(from: context, child: const NotificationsScreen()),
            ));
            if (mounted) setState(_refresh);
          },
        );
      },
    );
  }
}
