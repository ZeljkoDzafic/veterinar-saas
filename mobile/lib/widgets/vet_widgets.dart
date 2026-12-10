import 'dart:ui' show ImageFilter;

import 'package:flutter/material.dart';

import '../theme/vet_tokens.dart';

/// Zajednički widgeti za Veterinar-SAAS mobilnu aplikaciju.

/// Prozirna staklena navigacijska traka (iOS materijal efekt).
class VetGlassBar extends StatelessWidget {
  const VetGlassBar({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;

    return ClipRect(
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 12, sigmaY: 12),
        child: Container(
          decoration: BoxDecoration(
            color: colorScheme.surface.withValues(alpha: 0.8),
            border: Border(
              top: BorderSide(
                color: colorScheme.outlineVariant.withValues(alpha: 0.5),
                width: 0.5,
              ),
            ),
          ),
          child: child,
        ),
      ),
    );
  }
}

/// Kartica za prikaz ordinacije u direktorijumu.
class PracticeCard extends StatelessWidget {
  const PracticeCard({
    super.key,
    required this.name,
    required this.address,
    required this.city,
    required this.distanceKm,
    required this.phone,
    this.nextAvailableSlot,
    this.species = const [],
    this.languages = const [],
    this.rating,
    this.reviewCount = 0,
    this.sponsored = false,
    this.onTap,
  });

  final String name;
  final String address;
  final String city;
  final double distanceKm;
  final String phone;
  final DateTime? nextAvailableSlot;
  final List<String> species;
  final List<String> languages;
  final double? rating;
  final int reviewCount;
  final bool sponsored;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    final TextTheme textTheme = Theme.of(context).textTheme;

    return Card(
      margin: const EdgeInsets.symmetric(
        horizontal: VetTokens.spaceMd,
        vertical: VetTokens.spaceSm,
      ),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
        child: Padding(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          children: [
                            Text(
                              name,
                              style: textTheme.titleMedium?.copyWith(
                                fontWeight: FontWeight.w700,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                            if (sponsored) ...[
                              const SizedBox(width: VetTokens.spaceXs),
                              Chip(
                                label: Text(
                                  'Sponzorisano',
                                  style: textTheme.labelSmall?.copyWith(
                                    color: colorScheme.onPrimaryContainer,
                                  ),
                                ),
                                backgroundColor: colorScheme.primaryContainer,
                                side: BorderSide.none,
                                padding: EdgeInsets.zero,
                                labelPadding: const EdgeInsets.symmetric(
                                  horizontal: VetTokens.spaceXs,
                                ),
                                visualDensity: VisualDensity.compact,
                              ),
                            ],
                          ],
                        ),
                        const SizedBox(height: VetTokens.spaceXs),
                        Row(
                          children: [
                            Icon(
                              Icons.location_on_outlined,
                              size: 14,
                              color: colorScheme.onSurfaceVariant,
                            ),
                            const SizedBox(width: VetTokens.spaceXs),
                            Expanded(
                              child: Text(
                                '$address, $city • ${distanceKm.toStringAsFixed(1)} km',
                                style: textTheme.bodySmall?.copyWith(
                                  color: colorScheme.onSurfaceVariant,
                                ),
                                maxLines: 1,
                                overflow: TextOverflow.ellipsis,
                              ),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                  if (rating != null) ...[
                    const SizedBox(width: VetTokens.spaceSm),
                    Column(
                      children: [
                        Row(
                          children: [
                            Icon(Icons.star, size: 16, color: Colors.amber[700]),
                            const SizedBox(width: 2),
                            Text(
                              rating!.toStringAsFixed(1),
                              style: textTheme.labelMedium?.copyWith(
                                fontWeight: FontWeight.w600,
                              ),
                            ),
                          ],
                        ),
                        Text(
                          '($reviewCount)',
                          style: textTheme.labelSmall?.copyWith(
                            color: colorScheme.onSurfaceVariant,
                          ),
                        ),
                      ],
                    ),
                  ],
                ],
              ),
              const SizedBox(height: VetTokens.spaceSm),
              // Vrste životinja
              if (species.isNotEmpty) ...[
                Wrap(
                  spacing: VetTokens.spaceXs,
                  runSpacing: VetTokens.spaceXs,
                  children: species.map((s) {
                    final Color speciesColor = VetTokens.speciesColors[s] ?? colorScheme.primary;
                    return Chip(
                      label: Text(
                        _speciesDisplayName(s),
                        style: textTheme.labelSmall?.copyWith(
                          color: speciesColor,
                          fontWeight: FontWeight.w500,
                        ),
                      ),
                      avatar: Icon(
                        _speciesIcon(s),
                        size: 14,
                        color: speciesColor,
                      ),
                      backgroundColor: speciesColor.withValues(alpha: 0.1),
                      side: BorderSide(color: speciesColor.withValues(alpha: 0.3)),
                      padding: EdgeInsets.zero,
                      labelPadding: const EdgeInsets.symmetric(
                        horizontal: VetTokens.spaceXs,
                      ),
                      visualDensity: VisualDensity.compact,
                    );
                  }).toList(),
                ),
                const SizedBox(height: VetTokens.spaceSm),
              ],
              // Jezici
              if (languages.isNotEmpty) ...[
                Wrap(
                  spacing: VetTokens.spaceXs,
                  runSpacing: VetTokens.spaceXs,
                  children: languages.map((l) => Chip(
                    label: Text(
                      l.toUpperCase(),
                      style: textTheme.labelSmall?.copyWith(
                        color: colorScheme.onSurfaceVariant,
                      ),
                    ),
                    backgroundColor: colorScheme.surfaceContainerHighest,
                    side: BorderSide(color: colorScheme.outlineVariant),
                    padding: EdgeInsets.zero,
                    labelPadding: const EdgeInsets.symmetric(
                      horizontal: VetTokens.spaceXs,
                    ),
                    visualDensity: VisualDensity.compact,
                  )).toList(),
                ),
                const SizedBox(height: VetTokens.spaceSm),
              ],
              // Sljedeći termin i telefon
              Row(
                children: [
                  if (nextAvailableSlot != null) ...[
                    Icon(
                      Icons.schedule_outlined,
                      size: 16,
                      color: colorScheme.primary,
                    ),
                    const SizedBox(width: VetTokens.spaceXs),
                    Text(
                      'Sljedeći: ${_formatSlot(nextAvailableSlot!)}',
                      style: textTheme.bodySmall?.copyWith(
                        color: colorScheme.primary,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    const SizedBox(width: VetTokens.spaceMd),
                  ],
                  Expanded(child: Container()),
                  Icon(
                    Icons.phone_outlined,
                    size: 18,
                    color: colorScheme.primary,
                  ),
                  const SizedBox(width: VetTokens.spaceXs),
                  Text(
                    phone,
                    style: textTheme.bodyMedium?.copyWith(
                      color: colorScheme.primary,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _speciesDisplayName(String code) {
    const Map<String, String> names = {
      'CANINE': 'Psi',
      'FELINE': 'Mačke',
      'EQUINE': 'Konji',
      'BOVINE': 'Goveda',
      'AVIAN': 'Ptice',
      'REPTILE': 'Gmazovi',
      'SMALL_MAMMAL': 'Sitni ssaci',
      'EXOTIC': 'Ekskotične',
      'WILDLIFE': 'Divlje',
    };
    return names[code] ?? code;
  }

  IconData _speciesIcon(String code) {
    const Map<String, IconData> icons = {
      'CANINE': Icons.pets,
      'FELINE': Icons.pets,
      'EQUINE': Icons.agriculture,
      'BOVINE': Icons.agriculture,
      'AVIAN': Icons.flight,
      'REPTILE': Icons.bug_report,
      'SMALL_MAMMAL': Icons.pets,
      'EXOTIC': Icons.auto_awesome,
      'WILDLIFE': Icons.nature,
    };
    return icons[code] ?? Icons.pets;
  }

  String _formatSlot(DateTime slot) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final slotDate = DateTime(slot.year, slot.month, slot.day);

    if (slotDate == today) {
      return 'Danas ${_timeOfDay(slot)}';
    } else if (slotDate == today.add(const Duration(days: 1))) {
      return 'Sutra ${_timeOfDay(slot)}';
    } else {
      return '${_dayName(slot.weekday)} ${_timeOfDay(slot)}';
    }
  }

  String _timeOfDay(DateTime dt) {
    final hour = dt.hour.toString().padLeft(2, '0');
    final minute = dt.minute.toString().padLeft(2, '0');
    return '$hour:$minute';
  }

  String _dayName(int weekday) {
    const List<String> days = [
      'Pon', 'Uto', 'Sri', 'Čet', 'Pet', 'Sub', 'Ned'
    ];
    return days[weekday - 1];
  }
}

/// Status badge za termine/vakcinacije.
class StatusBadge extends StatelessWidget {
  const StatusBadge({
    super.key,
    required this.label,
    required this.status,
    this.type = StatusType.appointment,
  });

  final String label;
  final String status;
  final StatusType type;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    final TextTheme textTheme = Theme.of(context).textTheme;

    Color backgroundColor;
    Color textColor;

    switch (type) {
      case StatusType.appointment:
        backgroundColor = VetTokens.appointmentStatusColors[status]?.withValues(alpha: 0.15) ?? colorScheme.surfaceContainerHighest;
        textColor = VetTokens.appointmentStatusColors[status] ?? colorScheme.onSurfaceVariant;
        break;
      case StatusType.vaccination:
        backgroundColor = VetTokens.vaccinationStatusColors[status]?.withValues(alpha: 0.15) ?? colorScheme.surfaceContainerHighest;
        textColor = VetTokens.vaccinationStatusColors[status] ?? colorScheme.onSurfaceVariant;
        break;
      case StatusType.medication:
        backgroundColor = colorScheme.primaryContainer;
        textColor = colorScheme.onPrimaryContainer;
        break;
    }

    return Container(
      padding: const EdgeInsets.symmetric(
        horizontal: VetTokens.spaceSm,
        vertical: VetTokens.spaceXs,
      ),
      decoration: BoxDecoration(
        color: backgroundColor,
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label,
            style: textTheme.labelSmall?.copyWith(
              color: textColor,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}

enum StatusType {
  appointment,
  vaccination,
  medication,
}

/// Prazno stanje sa ilustracijom i porukom.
class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.icon,
    required this.title,
    required this.message,
    this.actionLabel,
    this.onAction,
  });

  final IconData icon;
  final String title;
  final String message;
  final String? actionLabel;
  final VoidCallback? onAction;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    final TextTheme textTheme = Theme.of(context).textTheme;

    return Center(
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceXl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              padding: const EdgeInsets.all(VetTokens.spaceLg),
              decoration: BoxDecoration(
                color: colorScheme.primaryContainer.withValues(alpha: 0.3),
                shape: BoxShape.circle,
              ),
              child: Icon(
                icon,
                size: 48,
                color: colorScheme.primary,
              ),
            ),
            const SizedBox(height: VetTokens.spaceLg),
            Text(
              title,
              style: textTheme.headlineSmall?.copyWith(
                color: colorScheme.onSurface,
                fontWeight: FontWeight.w600,
              ),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Text(
              message,
              style: textTheme.bodyMedium?.copyWith(
                color: colorScheme.onSurfaceVariant,
              ),
              textAlign: TextAlign.center,
            ),
            if (actionLabel != null && onAction != null) ...[
              const SizedBox(height: VetTokens.spaceLg),
              FilledButton.icon(
                onPressed: onAction,
                icon: const Icon(Icons.add),
                label: Text(actionLabel!),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

/// Loading shimmer placeholder.
class ShimmerPlaceholder extends StatefulWidget {
  const ShimmerPlaceholder({
    super.key,
    this.width,
    this.height,
    this.borderRadius = VetTokens.radiusMedium,
  });

  final double? width;
  final double? height;
  final double borderRadius;

  @override
  State<ShimmerPlaceholder> createState() => _ShimmerPlaceholderState();
}

class _ShimmerPlaceholderState extends State<ShimmerPlaceholder>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      duration: const Duration(milliseconds: 1500),
      vsync: this,
    )..repeat(reverse: true);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;

    return AnimatedBuilder(
      animation: _controller,
      builder: (context, child) {
        return Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(widget.borderRadius),
            gradient: LinearGradient(
              begin: Alignment.centerLeft,
              end: Alignment.centerRight,
              colors: [
                colorScheme.surfaceContainerHighest,
                colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
                colorScheme.surfaceContainerHighest,
              ],
              stops: [
                _controller.value - 0.3,
                _controller.value,
                _controller.value + 0.3,
              ].map((v) => v.clamp(0.0, 1.0)).toList(),
            ),
          ),
        );
      },
    );
  }
}

/// Species filter chip za direktorijum.
class SpeciesFilterChip extends StatelessWidget {
  const SpeciesFilterChip({
    super.key,
    required this.speciesCode,
    required this.isSelected,
    required this.onTap,
  });

  final String speciesCode;
  final bool isSelected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    final TextTheme textTheme = Theme.of(context).textTheme;

    final Color speciesColor = VetTokens.speciesColors[speciesCode] ?? colorScheme.primary;
    final IconData speciesIcon = _speciesIcon(speciesCode);

    return FilterChip(
      selected: isSelected,
      onSelected: (_) => onTap(),
      label: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(speciesIcon, size: 16, color: isSelected ? colorScheme.onPrimaryContainer : speciesColor),
          const SizedBox(width: VetTokens.spaceXs),
          Text(_speciesDisplayName(speciesCode)),
        ],
      ),
      selectedColor: speciesColor,
      backgroundColor: colorScheme.surfaceContainerHighest,
      labelStyle: textTheme.labelMedium?.copyWith(
        color: isSelected ? colorScheme.onPrimaryContainer : colorScheme.onSurface,
        fontWeight: isSelected ? FontWeight.w600 : FontWeight.w400,
      ),
      side: BorderSide(
        color: isSelected ? speciesColor : colorScheme.outlineVariant,
      ),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
      ),
      padding: const EdgeInsets.symmetric(
        horizontal: VetTokens.spaceSm,
        vertical: VetTokens.spaceXs,
      ),
      visualDensity: VisualDensity.compact,
    );
  }

  String _speciesDisplayName(String code) {
    const Map<String, String> names = {
      'CANINE': 'Psi',
      'FELINE': 'Mačke',
      'EQUINE': 'Konji',
      'BOVINE': 'Goveda',
      'AVIAN': 'Ptice',
      'REPTILE': 'Gmazovi',
      'SMALL_MAMMAL': 'Sitni ssaci',
      'EXOTIC': 'Ekskotične',
      'WILDLIFE': 'Divlje',
    };
    return names[code] ?? code;
  }

  IconData _speciesIcon(String code) {
    const Map<String, IconData> icons = {
      'CANINE': Icons.pets,
      'FELINE': Icons.pets,
      'EQUINE': Icons.agriculture,
      'BOVINE': Icons.agriculture,
      'AVIAN': Icons.flight,
      'REPTILE': Icons.bug_report,
      'SMALL_MAMMAL': Icons.pets,
      'EXOTIC': Icons.auto_awesome,
      'WILDLIFE': Icons.nature,
    };
    return icons[code] ?? Icons.pets;
  }
}