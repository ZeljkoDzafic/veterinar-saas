// Placeholder za PracticeDetailScreen
import 'package:flutter/material.dart';
import '../../models/practice_search_item.dart';
import '../../theme/vet_tokens.dart';
import '../../l10n/app_localizations.dart';
import '../../widgets/vet_widgets.dart';

class PracticeDetailScreen extends StatelessWidget {
  final PracticeSearchItem practice;

  const PracticeDetailScreen({super.key, required this.practice});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(practice.name)),
      body: CustomScrollView(
        slivers: [
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.all(VetTokens.spaceMd),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Header sa osnovnim info
                  Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(practice.name, style: textTheme.headlineSmall?.copyWith(fontWeight: FontWeight.w600)),
                            const SizedBox(height: 2),
                            Text('${practice.address}, ${practice.city}', style: textTheme.bodyMedium?.copyWith(color: colorScheme.onSurfaceVariant)),
                          ],
                        ),
                      ),
                      if (practice.sponsored)
                        Chip(
                          label: Text('Sponzorisano', style: textTheme.labelSmall?.copyWith(color: colorScheme.onPrimaryContainer)),
                          backgroundColor: colorScheme.primaryContainer,
                        ),
                    ],
                  ),
                  const SizedBox(height: VetTokens.spaceMd),

                  // Kontakt i status
                  Row(
                    children: [
                      Expanded(
                        child: _InfoChip(icon: Icons.phone, label: practice.phone, color: colorScheme.primary, onTap: () {}),
                      ),
                      const SizedBox(width: VetTokens.spaceSm),
                      Expanded(
                        child: _InfoChip(
                          icon: practice.openNow ? Icons.check_circle : Icons.cancel,
                          label: practice.openNow ? 'Otvoreno' : 'Zatvoreno',
                          color: practice.openNow ? VetTokens.success : VetTokens.error,
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: VetTokens.spaceSm),
                  Row(
                    children: [
                      Expanded(
                        child: _InfoChip(
                          icon: Icons.access_time,
                          label: '${practice.distanceKm.toStringAsFixed(1)} km',
                          color: colorScheme.primary,
                        ),
                      ),
                      const SizedBox(width: VetTokens.spaceSm),
                      if (practice.emergencyAvailable)
                        Expanded(
                          child: _InfoChip(
                            icon: Icons.emergency,
                            label: 'Hitna pomoć',
                            color: VetTokens.emergency,
                          ),
                        ),
                    ],
                  ),
                  const SizedBox(height: VetTokens.spaceLg),

                  // Vrste životinja
                  if (practice.species.isNotEmpty) ...[
                    Text('Vrste životinje', style: textTheme.titleMedium),
                    const SizedBox(height: VetTokens.spaceSm),
                    Wrap(
                      spacing: VetTokens.spaceXs,
                      runSpacing: VetTokens.spaceXs,
                      children: practice.species.map((s) => Chip(
                        label: Text(_speciesDisplayName(s)),
                        avatar: Icon(_speciesIcon(s), size: 14, color: VetTokens.speciesColors[s] ?? colorScheme.primary),
                        backgroundColor: (VetTokens.speciesColors[s] ?? colorScheme.primary).withOpacity(0.1),
                        side: BorderSide(color: (VetTokens.speciesColors[s] ?? colorScheme.primary).withOpacity(0.3)),
                      )).toList(),
                    ),
                    const SizedBox(height: VetTokens.spaceLg),
                  ],

                  // Jezici
                  if (practice.languages.isNotEmpty) ...[
                    Text('Jezici', style: textTheme.titleMedium),
                    const SizedBox(height: VetTokens.spaceSm),
                    Wrap(
                      spacing: VetTokens.spaceXs,
                      runSpacing: VetTokens.spaceXs,
                      children: practice.languages.map((l) => Chip(
                        label: Text(l.toUpperCase()),
                        backgroundColor: colorScheme.surfaceVariant,
                        side: BorderSide(color: colorScheme.outlineVariant),
                      )).toList(),
                    ),
                    const SizedBox(height: VetTokens.spaceLg),
                  ],

                  // Ocjena
                  if (practice.rating != null) ...[
                    Row(
                      children: [
                        Icon(Icons.star, color: Colors.amber[700], size: 20),
                        const SizedBox(width: 4),
                        Text(practice.rating!.toStringAsFixed(1), style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
                        const SizedBox(width: 4),
                        Text('(${practice.reviewCount} recenzija)', style: textTheme.bodyMedium?.copyWith(color: colorScheme.onSurfaceVariant)),
                      ],
                    ),
                    const SizedBox(height: VetTokens.spaceLg),
                  ],

                  // Booking gumb
                  SizedBox(
                    width: double.infinity,
                    child: FilledButton.icon(
                      onPressed: () {
                        // TODO: Navigacija na booking tok
                      },
                      icon: const Icon(Icons.calendar_month),
                      label: Text(l10n.bookAppointment),
                      style: FilledButton.styleFrom(padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceMd)),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  String _speciesDisplayName(String code) {
    const Map<String, String> names = {
      'CANINE': 'Psi', 'FELINE': 'Mačke', 'EQUINE': 'Konji', 'BOVINE': 'Goveda',
      'AVIAN': 'Ptice', 'REPTILE': 'Gmazovi', 'SMALL_MAMMAL': 'Sitni ssaci',
      'EXOTIC': 'Ekskotične', 'WILDLIFE': 'Divlje',
    };
    return names[code] ?? code;
  }

  IconData _speciesIcon(String code) {
    const Map<String, IconData> icons = {
      'CANINE': Icons.pets, 'FELINE': Icons.pets, 'EQUINE': Icons.agriculture,
      'BOVINE': Icons.agriculture, 'AVIAN': Icons.flight, 'REPTILE': Icons.bug_report,
      'SMALL_MAMMAL': Icons.pets, 'EXOTIC': Icons.auto_awesome, 'WILDLIFE': Icons.nature,
    };
    return icons[code] ?? Icons.pets;
  }
}

class _InfoChip extends StatelessWidget {
  const _InfoChip({required this.icon, required this.label, required this.color, this.onTap});
  final IconData icon; final String label; final Color color; final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceMd, vertical: VetTokens.spaceSm),
        decoration: BoxDecoration(
          color: color.withOpacity(0.1),
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          border: Border.all(color: color.withOpacity(0.3)),
        ),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(icon, size: 18, color: color),
            const SizedBox(width: VetTokens.spaceXs),
            Text(label, style: Theme.of(context).textTheme.labelMedium?.copyWith(color: color, fontWeight: FontWeight.w600)),
          ],
        ),
      ),
    );
  }
}