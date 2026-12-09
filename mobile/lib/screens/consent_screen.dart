// Placeholder za ConsentScreen
import 'package:flutter/material.dart';
import '../../theme/vet_tokens.dart';
import '../../l10n/app_localizations.dart';

class ConsentScreen extends StatelessWidget {
  const ConsentScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.consents)),
      body: ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(VetTokens.spaceMd),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Trenutne saglasnosti', style: Theme.of(context).textTheme.titleMedium),
                  const SizedBox(height: VetTokens.spaceMd),
                  _ConsentTile(
                    title: 'Primer Vet Ordinacija',
                    scope: 'Klinički zapis, Vakcinacije, Lijekovi',
                    expires: '31.12.2026',
                    onRevoke: () {},
                  ),
                ],
              ),
            ),
          ),
          const SizedBox(height: VetTokens.spaceLg),
          FilledButton.icon(
            onPressed: () {
              // TODO: Dodaj novu saglasnost
            },
            icon: const Icon(Icons.add),
            label: Text(l10n.grantConsent),
          ),
        ],
      ),
    );
  }
}

class _ConsentTile extends StatelessWidget {
  const _ConsentTile({required this.title, required this.scope, required this.expires, required this.onRevoke});
  final String title; final String scope; final String expires; final VoidCallback onRevoke;

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    final colorScheme = Theme.of(context).colorScheme;
    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
            const SizedBox(height: VetTokens.spaceXs),
            Text(scope, style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant)),
            const SizedBox(height: VetTokens.spaceXs),
            Text('Važi do: $expires', style: textTheme.labelSmall?.copyWith(color: colorScheme.onSurfaceVariant)),
            const SizedBox(height: VetTokens.spaceSm),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton.icon(
                onPressed: onRevoke,
                icon: const Icon(Icons.revoke, size: 18),
                label: const Text('Opozovi'),
                style: TextButton.styleFrom(foregroundColor: VetTokens.error),
              ),
            ),
          ],
        ),
      ),
    );
  }
}