import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

// flutter_localizations se NE importuje direktno — AppLocalizations.localizationsDelegates vec
// ukljucuje sve Material/Widgets/Cupertino delegate. Paket ostaje u pubspec.yaml jer ga
// generisani kod koristi.
import 'l10n/app_localizations.dart';
import 'locale_resolution.dart';
import 'screens/directory_screen.dart';
import 'screens/emergency_screen.dart';
import 'screens/portal_screen.dart';
import 'session/portal_session.dart';
import 'theme/app_theme.dart';
import 'widgets/vet_widgets.dart';

void main() {
  runApp(const VeterinarApp());
}

class VeterinarApp extends StatelessWidget {
  const VeterinarApp({super.key});

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      onGenerateTitle: (BuildContext context) => AppLocalizations.of(context)!.appTitle,
      debugShowCheckedModeBanner: false,

      // Jezik prati sistemsku postavku uređaja; fallback je bosanski (isti izbor kao
      // SetUiLocale::FALLBACK_LOCALE na platformi), nikad engleski — Flutter bi inače pao na
      // prvi podržani locale iz liste.
      localizationsDelegates: AppLocalizations.localizationsDelegates,
      supportedLocales: AppLocalizations.supportedLocales,
      localeResolutionCallback: resolveAppLocale,

      // Dizajn sistem: svijetla i tamna tema prate sistem.
      theme: AppTheme.light(),
      darkTheme: AppTheme.dark(),
      themeMode: ThemeMode.system,
      home: const HomeShell(),
    );
  }
}

/// Tri taba: Ordinacije, Moj portal (token prijava) i Hitna pomoć.
///
/// Portal je tab, NE gate: direktorijum i hitna pomoć rade bez prijave i nikad se ne smiju naći
/// iza login ekrana (AGENTS.md pravilo 8).
///
/// Slobodni termini NAMJERNO nemaju svoj tab: javni ugovor (`GET /public/slots`) traži I
/// `location_id` I `service_id`, pa "pretraga termina po gradu" kroz njega nije izvodljiva.
/// Termini zato žive unutar profila ordinacije, nakon izbora usluge — to je jedini tok koji
/// javni API stvarno podržava. Direktorijum uz svaku ordinaciju prikazuje `next_available_slot`,
/// pa vlasnik i dalje odmah vidi ko ima najskoriji slobodan termin.
///
/// Hitna pomoć je UVIJEK na jedan dodir i bez ikakve prijave (AGENTS.md pravilo 8 — telefon
/// prije bilo kakvog booking koraka, bez izuzetka).
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;
  final PortalSession _session = PortalSession(store: SecureTokenStore());

  @override
  void initState() {
    super.initState();
    _session.restore();
  }

  @override
  void dispose() {
    _session.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;

    return Scaffold(
      // Sadrzaj prolazi ispod prozirne tab trake (iOS materijal).
      extendBody: true,
      body: IndexedStack(
        index: _index,
        children: <Widget>[const DirectoryScreen(), PortalScreen(session: _session), const EmergencyScreen()],
      ),
      bottomNavigationBar: VetGlassBar(
        child: NavigationBar(
          selectedIndex: _index,
          onDestinationSelected: (int i) {
            HapticFeedback.selectionClick();
            setState(() => _index = i);
          },
          destinations: <NavigationDestination>[
            NavigationDestination(
              icon: const Icon(Icons.search_rounded),
              label: l10n.tabPractices,
            ),
            NavigationDestination(
              icon: const Icon(Icons.person_outline_rounded),
              selectedIcon: const Icon(Icons.person_rounded),
              label: l10n.tabPortal,
            ),
            // Hitna pomoc je uvijek crvena, i kad nije izabrana: mora se naci bez trazenja.
            NavigationDestination(
              icon: Icon(Icons.emergency, color: Theme.of(context).colorScheme.error),
              label: l10n.tabEmergency,
            ),
          ],
        ),
      ),
    );
  }
}