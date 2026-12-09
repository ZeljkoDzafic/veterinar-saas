// Placeholder za SettingsScreen
import 'package:flutter/material.dart';
import '../../theme/vet_tokens.dart';
import '../../l10n/app_localizations.dart';

class SettingsScreen extends StatelessWidget {
  const SettingsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(l10n.settings)),
      body: ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: [
          // Jezik
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: Icon(Icons.language, color: colorScheme.primary),
                  title: Text(l10n.language),
                  subtitle: Text('Bosanski (latinica)'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    // TODO: Promjena jezika
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: VetTokens.spaceMd),

          // Tema
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: Icon(Icons.palette, color: colorScheme.primary),
                  title: Text(l10n.theme),
                  subtitle: Text(l10n.systemTheme),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    // TODO: Promjena teme
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: VetTokens.spaceMd),

          // Obavještenja
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: Icon(Icons.notifications, color: colorScheme.primary),
                  title: Text(l10n.notifications),
                  subtitle: Text('Push, Email, SMS, WhatsApp'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    // TODO: Postavke obavještenja
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: VetTokens.spaceMd),

          // Offline podaci
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: Icon(Icons.cloud_off, color: colorScheme.primary),
                  title: Text('Offline podaci'),
                  subtitle: Text('Upravljanje keširanim podacima'),
                  trailing: const Icon(Icons.chevron_right),
                  onTap: () {
                    // TODO: Offline management
                  },
                ),
              ],
            ),
          ),
          const SizedBox(height: VetTokens.spaceMd),

          // O aplikaciji
          Card(
            child: Column(
              children: [
                ListTile(
                  leading: Icon(Icons.info, color: colorScheme.primary),
                  title: Text('O aplikaciji'),
                  subtitle: Text('Verzija 1.0.0'),
                  onTap: () {
                    // TODO: About dialog
                  },
                ),
                ListTile(
                  leading: Icon(Icons.privacy_tip, color: colorScheme.primary),
                  title: Text('Privatnost i uslovi'),
                  onTap: () {
                    // TODO: Privacy policy
                  },
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}