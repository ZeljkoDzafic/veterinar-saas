import 'package:flutter/material.dart';

import '../l10n/app_localizations.dart';
import '../models/animal.dart';
import '../models/lab_sample.dart';
import '../models/withdrawal.dart';
import '../theme/vet_tokens.dart';
import '../util/format.dart';
import '../util/labels.dart';
import 'animal_silhouette.dart';

/// ID kartica ljubimca: zaobljena pješčana kartica sa siluetom (ili fotografijom kad je bude),
/// imenom, rasom i ključnim podacima (mikročip, starost, težina).
class PetIdCard extends StatelessWidget {
  const PetIdCard({super.key, required this.animal, this.onTap});

  final Animal animal;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    final ColorScheme cs = theme.colorScheme;
    final List<MapEntry<String, String>> facts = <MapEntry<String, String>>[
      if (animal.microchip != null) MapEntry<String, String>(l10n.petMicrochip, animal.microchip!),
      if (animal.age != null) MapEntry<String, String>(l10n.petAge, animal.age!),
      if (animal.weightKg != null) MapEntry<String, String>(l10n.petWeight, l10n.weightKg(fmtKg(animal.weightKg!))),
    ];

    return Semantics(
      button: onTap != null,
      label: '${l10n.petIdCard}: ${animal.name}',
      child: Material(
        color: cs.secondaryContainer,
        borderRadius: BorderRadius.circular(VetTokens.radiusXLarge),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: onTap,
          child: Padding(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: <Widget>[
                Container(
                  width: 76,
                  height: 92,
                  decoration: BoxDecoration(
                    color: cs.surface,
                    borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
                    border: Border.all(color: cs.primary.withValues(alpha: 0.25), width: 1.5),
                  ),
                  alignment: Alignment.center,
                  child: AnimalSilhouette(kind: animal.silhouette, size: 56),
                ),
                const SizedBox(width: VetTokens.spaceMd),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: <Widget>[
                      Text(
                        l10n.petIdCard.toUpperCase(),
                        style: theme.textTheme.labelSmall?.copyWith(color: cs.onSecondaryContainer.withValues(alpha: 0.7), letterSpacing: 1.2),
                      ),
                      const SizedBox(height: 2),
                      Text(animal.name, style: theme.textTheme.titleLarge?.copyWith(color: cs.onSecondaryContainer)),
                      Text(
                        <String?>[animal.species, animal.breed, if (animal.sex != null) sexLabel(l10n, animal.sex)]
                            .whereType<String>()
                            .where((String e) => e.isNotEmpty)
                            .join(' · '),
                        style: theme.textTheme.bodyMedium?.copyWith(color: cs.onSecondaryContainer),
                      ),
                      const SizedBox(height: VetTokens.spaceSm),
                      for (final MapEntry<String, String> f in facts)
                        Padding(
                          padding: const EdgeInsets.only(top: 2),
                          child: Text.rich(
                            TextSpan(children: <InlineSpan>[
                              TextSpan(text: '${f.key}: ', style: TextStyle(color: cs.onSecondaryContainer.withValues(alpha: 0.7))),
                              TextSpan(text: f.value, style: const TextStyle(fontWeight: FontWeight.w600)),
                            ]),
                            style: theme.textTheme.bodySmall?.copyWith(color: cs.onSecondaryContainer),
                          ),
                        ),
                    ],
                  ),
                ),
                if (onTap != null) Icon(Icons.chevron_right_rounded, color: cs.onSecondaryContainer),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Pilula sa zastavicom rezultata (N / H / L / HH / LL / A / P) — boja nije jedini nosilac značenja:
/// uvijek ima i tekst.
class FlagChip extends StatelessWidget {
  const FlagChip({super.key, required this.flag});

  final String? flag;

  @override
  Widget build(BuildContext context) {
    final String f = flag ?? 'N';
    final Color color = VetTokens.labFlagColors[f] ?? Theme.of(context).colorScheme.outline;
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final bool abnormal = LabResultRow.abnormalFlags.contains(f);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.14),
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
        border: Border.all(color: color.withValues(alpha: 0.5)),
      ),
      child: Row(mainAxisSize: MainAxisSize.min, children: <Widget>[
        Icon(abnormal ? Icons.error_outline_rounded : Icons.check_rounded, size: 14, color: color),
        const SizedBox(width: 4),
        Text(flagLabel(l10n, f), style: Theme.of(context).textTheme.labelSmall?.copyWith(color: color, fontWeight: FontWeight.w700)),
      ]),
    );
  }
}

/// Kalendarska "traka": datum kao blok lijevo, naziv i rok desno. Boja traka prati hitnost.
class DateRibbon extends StatelessWidget {
  const DateRibbon({super.key, required this.date, required this.title, this.subtitle, this.trailing, this.accent});

  final DateTime? date;
  final String title;
  final String? subtitle;
  final String? trailing;
  final Color? accent;

  static const List<String> _months = <String>['JAN', 'FEB', 'MAR', 'APR', 'MAJ', 'JUN', 'JUL', 'AVG', 'SEP', 'OKT', 'NOV', 'DEC'];

  @override
  Widget build(BuildContext context) {
    final ThemeData theme = Theme.of(context);
    final Color color = accent ?? theme.colorScheme.primary;
    final DateTime? d = date?.toLocal();
    return Container(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
        border: Border.all(color: theme.colorScheme.outlineVariant),
      ),
      clipBehavior: Clip.antiAlias,
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: <Widget>[
            Container(
              width: 64,
              color: color.withValues(alpha: 0.14),
              padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceSm),
              child: Column(
                mainAxisAlignment: MainAxisAlignment.center,
                children: <Widget>[
                  Text(d == null ? '—' : d.day.toString(), style: theme.textTheme.titleLarge?.copyWith(color: color)),
                  Text(d == null ? '' : _months[d.month - 1], style: theme.textTheme.labelSmall?.copyWith(color: color, fontWeight: FontWeight.w700)),
                ],
              ),
            ),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(VetTokens.spaceMd),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: <Widget>[
                    Text(title, style: theme.textTheme.titleSmall),
                    if (subtitle != null && subtitle!.isNotEmpty)
                      Text(subtitle!, style: theme.textTheme.bodyMedium?.copyWith(color: theme.colorScheme.onSurfaceVariant)),
                    if (trailing != null)
                      Padding(
                        padding: const EdgeInsets.only(top: 2),
                        child: Text(trailing!, style: theme.textTheme.labelLarge?.copyWith(color: color, fontWeight: FontWeight.w700)),
                      ),
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Naslov sekcije unutar liste.
class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key});

  final String text;

  @override
  Widget build(BuildContext context) => Padding(
        padding: const EdgeInsets.only(top: VetTokens.spaceMd, bottom: VetTokens.spaceSm),
        child: Text(text, style: Theme.of(context).textTheme.titleMedium),
      );
}

/// Prazno stanje sa linijskom siluetom umjesto generičke ikone.
class SilhouetteEmpty extends StatelessWidget {
  const SilhouetteEmpty({super.key, required this.title, required this.message, this.kind = PetSilhouette.other});

  final String title;
  final String message;
  final PetSilhouette kind;

  @override
  Widget build(BuildContext context) {
    final ThemeData theme = Theme.of(context);
    return ListView(
      // ListView da RefreshIndicator radi i na praznoj listi
      padding: const EdgeInsets.all(VetTokens.spaceXl),
      children: <Widget>[
        const SizedBox(height: VetTokens.spaceLg),
        Center(child: AnimalSilhouette(kind: kind, size: 88, color: theme.colorScheme.primary.withValues(alpha: 0.55))),
        const SizedBox(height: VetTokens.spaceMd),
        Text(title, style: theme.textTheme.titleMedium, textAlign: TextAlign.center),
        const SizedBox(height: VetTokens.spaceSm),
        Text(message, style: theme.textTheme.bodyMedium?.copyWith(color: theme.colorScheme.onSurfaceVariant), textAlign: TextAlign.center),
      ],
    );
  }
}

/// Karenca: istaknuta kartica (narandžasti okvir dok je aktivna) sa danima do isteka po proizvodu
/// (meso / mlijeko / jaja) i napomenom "pomoć, ne pravni savjet".
class WithdrawalCard extends StatelessWidget {
  const WithdrawalCard({super.key, required this.withdrawal, required this.now});

  final Withdrawal withdrawal;
  final DateTime now;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    final bool active = withdrawal.isActiveAt(now);
    final Color accent = active ? VetTokens.withdrawalActive : VetTokens.success;
    final DateTime? until = withdrawal.latestUntil(now);
    final List<MapEntry<String, WithdrawalLine?>> lines = <MapEntry<String, WithdrawalLine?>>[
      MapEntry<String, WithdrawalLine?>(l10n.withdrawalMeat, withdrawal.meat),
      MapEntry<String, WithdrawalLine?>(l10n.withdrawalMilk, withdrawal.milk),
      MapEntry<String, WithdrawalLine?>(l10n.withdrawalEggs, withdrawal.eggs),
    ].where((MapEntry<String, WithdrawalLine?> e) => e.value != null).toList();

    return Container(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      decoration: BoxDecoration(
        color: active ? VetTokens.withdrawalActiveContainer.withValues(alpha: 0.6) : theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
        border: Border.all(color: accent, width: active ? 2 : 1),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: <Widget>[
          Row(children: <Widget>[
            Icon(active ? Icons.hourglass_top_rounded : Icons.check_circle_outline_rounded, color: accent),
            const SizedBox(width: VetTokens.spaceSm),
            Expanded(child: Text(withdrawal.productName ?? '—', style: theme.textTheme.titleMedium)),
          ]),
          if (active && until != null)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(l10n.withdrawalDoNotSell(fmtDate(until)), style: theme.textTheme.labelLarge?.copyWith(color: accent, fontWeight: FontWeight.w800)),
            ),
          const SizedBox(height: VetTokens.spaceSm),
          for (final MapEntry<String, WithdrawalLine?> e in lines) _line(context, l10n, e.key, e.value!),
          if (withdrawal.administeredAt != null)
            Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(l10n.administeredOn(fmtDate(withdrawal.administeredAt)), style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant)),
            ),
          if (withdrawal.notes != null)
            Padding(padding: const EdgeInsets.only(top: 4), child: Text(withdrawal.notes!, style: theme.textTheme.bodySmall)),
        ],
      ),
    );
  }

  Widget _line(BuildContext context, AppLocalizations l10n, String label, WithdrawalLine line) {
    final ThemeData theme = Theme.of(context);
    final bool lineActive = line.isActiveAt(now);
    final int days = line.daysRemaining(now) ?? 0;
    final Color c = lineActive ? VetTokens.withdrawalActive : VetTokens.success;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(children: <Widget>[
        SizedBox(width: 84, child: Text(label, style: theme.textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w700))),
        Expanded(child: Text(line.until == null ? '' : l10n.withdrawalUntil(fmtDate(line.until)), style: theme.textTheme.bodyMedium)),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 3),
          decoration: BoxDecoration(color: c.withValues(alpha: 0.14), borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
          child: Text(l10n.withdrawalDaysLeft(lineActive ? days : 0), style: theme.textTheme.labelMedium?.copyWith(color: c, fontWeight: FontWeight.w800)),
        ),
      ]),
    );
  }
}

/// Napomena "pomoć, ne pravni savjet": stalno vidljiva uz karence, ne zavisi od odgovora servera.
class WithdrawalDisclaimer extends StatelessWidget {
  const WithdrawalDisclaimer({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return Container(
      margin: const EdgeInsets.only(top: VetTokens.spaceSm),
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      decoration: BoxDecoration(color: theme.colorScheme.surfaceContainerHighest.withValues(alpha: 0.5), borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
      child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
        Icon(Icons.info_outline_rounded, size: 18, color: theme.colorScheme.onSurfaceVariant),
        const SizedBox(width: VetTokens.spaceSm),
        Expanded(child: Text(l10n.withdrawalDisclaimerFixed, style: theme.textTheme.bodySmall)),
      ]),
    );
  }
}
