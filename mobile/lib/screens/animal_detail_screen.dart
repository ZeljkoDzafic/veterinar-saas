// Placeholder za AnimalDetailScreen
import 'package:flutter/material.dart';
import '../../models/animal.dart';
import '../../theme/vet_tokens.dart';
import '../../widgets/vet_widgets.dart';
import '../../l10n/app_localizations.dart';

class AnimalDetailScreen extends StatelessWidget {
  final Animal animal;

  const AnimalDetailScreen({super.key, required this.animal});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(animal.name)),
      body: _loading ? const Center(child: CircularProgressIndicator()) : ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: [
          // Header sa osnovnim podacima
          Card(
            child: Padding(
              padding: const EdgeInsets.all(VetTokens.spaceMd),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      CircleAvatar(
                        radius: 30,
                        backgroundColor: VetTokens.speciesColors[animal.species]?.withOpacity(0.15) ?? colorScheme.primaryContainer,
                        child: Icon(
                          _speciesIcon(animal.species),
                          color: VetTokens.speciesColors[animal.species] ?? colorScheme.primary,
                          size: 30,
                        ),
                      ),
                      const SizedBox(width: VetTokens.spaceMd),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(animal.name, style: textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w600)),
                            const SizedBox(height: 2),
                            Wrap(
                              spacing: VetTokens.spaceXs,
                              runSpacing: VetTokens.spaceXs,
                              children: [
                                Chip(label: Text(animal.speciesDisplay), backgroundColor: colorScheme.primaryContainer),
                                Chip(label: Text(animal.sexDisplay), backgroundColor: colorScheme.secondaryContainer),
                                Chip(label: Text(animal.ageDisplay), backgroundColor: colorScheme.tertiaryContainer),
                              ],
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  if (animal.breed != null) ...[
                    const SizedBox(height: VetTokens.spaceMd),
                    _DetailRow(label: 'Rasa', value: animal.breed!),
                  ],
                  if (animal.microchip != null) ...[
                    const SizedBox(height: VetTokens.spaceXs),
                    _DetailRow(label: 'Mikročip', value: animal.microchip!),
                  ],
                  if (animal.colorMarkings != null) ...[
                    const SizedBox(height: VetTokens.spaceXs),
                    _DetailRow(label: 'Boja/Oznake', value: animal.colorMarkings!),
                  ],
                  if (animal.reproductiveStatus != null) ...[
                    const SizedBox(height: VetTokens.spaceXs),
                    _DetailRow(label: 'Reproduktivni status', value: animal.reproductiveStatus!),
                  ],
                ],
              ),
            ),
          ),

          const SizedBox(height: VetTokens.spaceLg),

          // Težina/BCS trend (placeholder)
          if (animal.weightKg != null || animal.bodyConditionScore != null) ...[
            Text('Vitalni parametri', style: textTheme.titleMedium),
            const SizedBox(height: VetTokens.spaceSm),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(VetTokens.spaceMd),
                child: Column(
                  children: [
                    if (animal.weightKg != null)
                      _DetailRow(label: 'Težina', value: '${animal.weightKg!.toStringAsFixed(1)} kg'),
                    if (animal.bodyConditionScore != null)
                      _DetailRow(label: 'BCS', value: '${animal.bodyConditionScore}/9'),
                  ],
                ),
              ),
            ),
            const SizedBox(height: VetTokens.spaceLg),
          ],

          // Upozorenja
          if (animal.alerts.isNotEmpty) ...[
            Text('Upozorenja', style: textTheme.titleMedium),
            const SizedBox(height: VetTokens.spaceSm),
            Card(
              color: VetTokens.errorContainer,
              child: Padding(
                padding: const EdgeInsets.all(VetTokens.spaceMd),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: animal.alerts.map((a) => Padding(
                    padding: const EdgeInsets.only(bottom: VetTokens.spaceXs),
                    child: Row(
                      children: [
                        Icon(Icons.warning_amber, color: VetTokens.error, size: 20),
                        const SizedBox(width: VetTokens.spaceSm),
                        Expanded(child: Text(a, style: textTheme.bodyMedium?.copyWith(color: VetTokens.onEmergency))),
                      ],
                    ),
                  )).toList(),
                ),
              ),
            ),
            const SizedBox(height: VetTokens.spaceLg),
          ],

          // Sekcije za vakcinacije, lijekove, dijagnoze - placeholder
          _SectionPlaceholder(title: 'Vakcinacije', icon: Icons.vaccines),
          _SectionPlaceholder(title: 'Lijekovi', icon: Icons.medication),
          _SectionPlaceholder(title: 'Dijagnoze', icon: Icons.medical_services),
          _SectionPlaceholder(title: 'Dokumenti', icon: Icons.description),
        ],
      ),
    );
  }

  bool get _loading => false;

  IconData _speciesIcon(String code) {
    const Map<String, IconData> icons = {
      'CANINE': Icons.pets, 'FELINE': Icons.pets, 'EQUINE': Icons.agriculture,
      'BOVINE': Icons.agriculture, 'AVIAN': Icons.flight, 'REPTILE': Icons.bug_report,
      'SMALL_MAMMAL': Icons.pets, 'EXOTIC': Icons.auto_awesome, 'WILDLIFE': Icons.nature,
    };
    return icons[code] ?? Icons.pets;
  }
}

class _DetailRow extends StatelessWidget {
  const _DetailRow({required this.label, required this.value});
  final String label; final String value;
  @override Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceXs),
      child: Row(
        children: [
          SizedBox(width: 120, child: Text(label, style: textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onSurfaceVariant))),
          Expanded(child: Text(value, style: textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w500))),
        ],
      ),
    );
  }
}

class _SectionPlaceholder extends StatelessWidget {
  const _SectionPlaceholder({required this.title, required this.icon});
  final String title; final IconData icon;
  @override Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    return Card(
      child: ListTile(
        leading: Icon(icon, color: Theme.of(context).colorScheme.primary),
        title: Text(title, style: textTheme.titleMedium),
        trailing: const Icon(Icons.chevron_right),
        onTap: () {},
      ),
    );
  }
}