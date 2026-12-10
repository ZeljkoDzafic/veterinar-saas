import 'package:flutter/material.dart';

import '../models/animal.dart';
import '../models/appointment.dart';
import '../models/vaccination.dart';
import '../models/medication.dart';
import '../theme/vet_tokens.dart';
import '../widgets/vet_widgets.dart';
import '../l10n/app_localizations.dart';
import 'animal_detail_screen.dart';
import 'vaccination_screen.dart';
import 'consent_screen.dart';
import 'settings_screen.dart';

/// Portal vlasnika - termini, životinje, vakcinacije, lijekovi, saglasnosti.
class PortalScreen extends StatefulWidget {
  const PortalScreen({super.key});

  @override
  State<PortalScreen> createState() => _PortalScreenState();
}

class _PortalScreenState extends State<PortalScreen> with SingleTickerProviderStateMixin {
  late TabController _tabController;

  // Podaci
  final List<Animal> _animals = [];
  final List<Appointment> _appointments = [];
  final List<Vaccination> _vaccinations = [];
  final List<Medication> _medications = [];
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 6, vsync: this);
    _loadData();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _loadData() async {
    setState(() => _loading = true);
    try {
      // TODO: Implementirati pravi API pozivi kada bude dostupan token
      // final animals = await _api.getAnimals();
      // final appointments = await _api.getAppointments();
      // final vaccinations = await _api.getVaccinations();
      // final medications = await _api.getMedications();
      //
      // setState(() {
      //   _animals = animals;
      //   _appointments = appointments;
      //   _vaccinations = vaccinations;
      //   _medications = medications;
      //   _loading = false;
      // });

      // Mock podaci za development
      await Future.delayed(const Duration(milliseconds: 500));
      setState(() => _loading = false);
    } catch (e) {
      setState(() => _loading = false);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Greška: $e'), backgroundColor: VetTokens.error),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.tabPortal),
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabs: [
            Tab(text: l10n.myAppointments),
            Tab(text: l10n.myAnimals),
            Tab(text: l10n.myVaccinations),
            Tab(text: l10n.myMedications),
            Tab(text: l10n.consents),
            Tab(text: l10n.settings),
          ],
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.logout),
            onPressed: _confirmLogout,
            tooltip: l10n.logout,
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : TabBarView(
              controller: _tabController,
              children: [
                _buildAppointmentsTab(l10n, colorScheme),
                _buildAnimalsTab(l10n, colorScheme),
                _buildVaccinationsTab(l10n, colorScheme),
                _buildMedicationsTab(l10n, colorScheme),
                _buildConsentsTab(l10n, colorScheme),
                _buildSettingsTab(l10n, colorScheme),
              ],
            ),
      floatingActionButton: _tabController.index == 1
          ? FloatingActionButton(
              onPressed: _addAnimal,
              child: const Icon(Icons.add),
            )
          : null,
    );
  }

  Widget _buildAppointmentsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    if (_appointments.isEmpty) {
      return EmptyState(
        icon: Icons.event_busy,
        title: l10n.noAppointments,
        message: 'Nemate zakazanih termina.',
        actionLabel: 'Zakaži termin',
        onAction: () => _tabController.animateTo(0), // Idi na direktorijum
      );
    }

    final upcoming = _appointments.where((a) => a.isUpcoming).toList();
    final past = _appointments.where((a) => a.isPast).toList();

    return ListView(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      children: [
        if (upcoming.isNotEmpty) ...[
          Text(l10n.upcoming, style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: VetTokens.spaceSm),
          ...upcoming.map((a) => _AppointmentTile(appointment: a, onCancel: () => _cancelAppointment(a))),
          const SizedBox(height: VetTokens.spaceLg),
        ],
        if (past.isNotEmpty) ...[
          Text(l10n.past, style: Theme.of(context).textTheme.titleMedium),
          const SizedBox(height: VetTokens.spaceSm),
          ...past.map((a) => _AppointmentTile(appointment: a, showActions: false)),
        ],
      ],
    );
  }

  Widget _buildAnimalsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    if (_animals.isEmpty) {
      return EmptyState(
        icon: Icons.pets,
        title: l10n.noAnimals,
        message: 'Dodajte svoju prvu životinju kako biste pratili njenu zdravstvenu karticu.',
        actionLabel: l10n.addAnimal,
        onAction: _addAnimal,
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      itemCount: _animals.length,
      itemBuilder: (context, index) {
        final animal = _animals[index];
        return _AnimalTile(animal: animal, onTap: () => _viewAnimal(animal));
      },
    );
  }

  Widget _buildVaccinationsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    if (_vaccinations.isEmpty) {
      return EmptyState(
        icon: Icons.vaccines,
        title: l10n.noVaccinations,
        message: 'Nema evidentiranih vakcinacija.',
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      itemCount: _vaccinations.length,
      itemBuilder: (context, index) {
        final v = _vaccinations[index];
        return _VaccinationTile(vaccination: v, onView: () => _viewVaccination(v));
      },
    );
  }

  Widget _buildMedicationsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    if (_medications.isEmpty) {
      return EmptyState(
        icon: Icons.medication,
        title: l10n.noMedications,
        message: 'Nema aktivnih lijekova.',
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      itemCount: _medications.length,
      itemBuilder: (context, index) {
        final m = _medications[index];
        return _MedicationTile(medication: m, onRefill: () => _requestRefill(m));
      },
    );
  }

  Widget _buildConsentsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    return const ConsentScreen(
      // TODO: Proslijediti API klijent
    );
  }

  Widget _buildSettingsTab(AppLocalizations l10n, ColorScheme colorScheme) {
    return const SettingsScreen(
      // TODO: Proslijediti postavke
    );
  }

  void _viewAnimal(Animal animal) {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => AnimalDetailScreen(animal: animal)),
    );
  }

  void _viewVaccination(Vaccination v) {
    Navigator.push(
      context,
      MaterialPageRoute(builder: (_) => VaccinationScreen(vaccination: v)),
    );
  }

  void _requestRefill(Medication m) {
    final l10n = AppLocalizations.of(context)!;
    // TODO: Implementirati refill zahtjev
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(l10n.refillRequested)),
    );
  }

  void _cancelAppointment(Appointment a) {
    final l10n = AppLocalizations.of(context)!;
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l10n.cancelAppointment),
        content: Text(l10n.confirmCancel),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(l10n.cancel)),
          FilledButton(
            onPressed: () {
              Navigator.pop(context);
              // TODO: Pozvati API za otkazivanje
              ScaffoldMessenger.of(context).showSnackBar(
                SnackBar(content: Text(l10n.appointmentCancelled)),
              );
            },
            child: Text(l10n.save),
          ),
        ],
      ),
    );
  }

  void _addAnimal() {
    // TODO: Dodaj životinju form
  }

  void _confirmLogout() {
    final l10n = AppLocalizations.of(context)!;
    showDialog(
      context: context,
      builder: (context) => AlertDialog(
        title: Text(l10n.logout),
        content: Text(l10n.confirmLogout),
        actions: [
          TextButton(onPressed: () => Navigator.pop(context), child: Text(l10n.cancel)),
          FilledButton(
            onPressed: () {
              Navigator.pop(context);
              // TODO: Implementirati logout
            },
            child: Text(l10n.logout),
          ),
        ],
      ),
    );
  }
}

class _AppointmentTile extends StatelessWidget {
  const _AppointmentTile({
    required this.appointment,
    this.onCancel,
    this.showActions = true,
  });

  final Appointment appointment;
  final VoidCallback? onCancel;
  final bool showActions;

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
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
                      Text(
                        appointment.animalName,
                        style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        '${appointment.serviceName} • ${appointment.practiceName}',
                        style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant),
                      ),
                    ],
                  ),
                ),
                StatusBadge(label: appointment.statusDisplay, status: appointment.status),
              ],
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Row(
              children: [
                Icon(Icons.calendar_today, size: 16, color: colorScheme.onSurfaceVariant),
                const SizedBox(width: VetTokens.spaceXs),
                Text(
                  '${_formatDate(appointment.startsAt)} • ${_formatTime(appointment.startsAt)}–${_formatTime(appointment.endsAt)}',
                  style: textTheme.bodyMedium,
                ),
                if (appointment.providerName != null) ...[
                  const SizedBox(width: VetTokens.spaceMd),
                  Icon(Icons.person, size: 16, color: colorScheme.onSurfaceVariant),
                  const SizedBox(width: VetTokens.spaceXs),
                  Text('Dr. ${appointment.providerName}', style: textTheme.bodyMedium),
                ],
              ],
            ),
            if (showActions && appointment.canCancel && onCancel != null) ...[
              const SizedBox(height: VetTokens.spaceSm),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: onCancel,
                  icon: const Icon(Icons.cancel_outlined, size: 18),
                  label: const Text('Otkaži'),
                  style: TextButton.styleFrom(foregroundColor: VetTokens.error),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  String _formatDate(DateTime dt) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final date = DateTime(dt.year, dt.month, dt.day);

    if (date == today) return 'Danas';
    if (date == today.add(const Duration(days: 1))) return 'Sutra';
    return '${dt.day}.${dt.month}.${dt.year}';
  }

  String _formatTime(DateTime dt) {
    return '${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';
  }
}

class _AnimalTile extends StatelessWidget {
  const _AnimalTile({required this.animal, required this.onTap});

  final Animal animal;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    final Color speciesColor = VetTokens.speciesColors[animal.species] ?? colorScheme.primary;

    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
        child: Padding(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          child: Row(
            children: [
              CircleAvatar(
                radius: 28,
                backgroundColor: speciesColor.withValues(alpha: 0.15),
                child: Icon(_speciesIcon(animal.species), color: speciesColor, size: 28),
              ),
              const SizedBox(width: VetTokens.spaceMd),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          animal.name,
                          style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600),
                        ),
                        const SizedBox(width: VetTokens.spaceXs),
                        Chip(
                          label: Text(animal.speciesDisplay, style: textTheme.labelSmall?.copyWith(color: speciesColor)),
                          backgroundColor: speciesColor.withValues(alpha: 0.1),
                          side: BorderSide(color: speciesColor.withValues(alpha: 0.3)),
                          visualDensity: VisualDensity.compact,
                        ),
                      ],
                    ),
                    const SizedBox(height: 2),
                    Text(
                      '${animal.sexDisplay} • ${animal.ageDisplay}',
                      style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant),
                    ),
                    if (animal.weightKg != null) ...[
                      const SizedBox(height: 2),
                      Text(
                        'Težina: ${animal.weightKg!.toStringAsFixed(1)} kg',
                        style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant),
                      ),
                    ],
                  ],
                ),
              ),
              Icon(Icons.chevron_right, color: colorScheme.onSurfaceVariant),
            ],
          ),
        ),
      ),
    );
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

class _VaccinationTile extends StatelessWidget {
  const _VaccinationTile({required this.vaccination, required this.onView});

  final Vaccination vaccination;
  final VoidCallback onView;

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      child: InkWell(
        onTap: onView,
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
                        Text(vaccination.vaccineName, style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
                        const SizedBox(height: 2),
                        Text('${vaccination.animalName} • ${vaccination.practiceName}', style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant)),
                      ],
                    ),
                  ),
                  StatusBadge(label: vaccination.statusDisplay, status: vaccination.status, type: StatusType.vaccination),
                ],
              ),
              const SizedBox(height: VetTokens.spaceSm),
              Row(
                children: [
                  Icon(Icons.calendar_today, size: 16, color: colorScheme.onSurfaceVariant),
                  const SizedBox(width: VetTokens.spaceXs),
                  Text('Datuma: ${_formatDate(vaccination.administeredAt)}', style: textTheme.bodyMedium),
                  if (vaccination.nextDueDate != null) ...[
                    const SizedBox(width: VetTokens.spaceMd),
                    Icon(Icons.schedule, size: 16, color: colorScheme.onSurfaceVariant),
                    const SizedBox(width: VetTokens.spaceXs),
                    Text('Sljedeći: ${_formatDate(vaccination.nextDueDate!)}', style: textTheme.bodyMedium),
                  ],
                ],
              ),
              const SizedBox(height: VetTokens.spaceSm),
              Row(
                children: [
                  Text('Batch: ${vaccination.batchNumber}', style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant)),
                  const Spacer(),
                  TextButton.icon(
                    onPressed: onView,
                    icon: const Icon(Icons.picture_as_pdf, size: 18),
                    label: const Text('Certifikat'),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }

  String _formatDate(DateTime dt) {
    return '${dt.day}.${dt.month}.${dt.year}';
  }
}

class _MedicationTile extends StatelessWidget {
  const _MedicationTile({required this.medication, required this.onRefill});

  final Medication medication;
  final VoidCallback onRefill;

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Card(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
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
                      Text(medication.name, style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
                      const SizedBox(height: 2),
                      Text('${medication.animalName} • ${medication.dosageText} ${medication.frequencyDisplay}', style: textTheme.bodySmall?.copyWith(color: colorScheme.onSurfaceVariant)),
                    ],
                  ),
                ),
                StatusBadge(label: medication.statusDisplay, status: medication.status, type: StatusType.medication),
              ],
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Row(
              children: [
                Icon(Icons.medication, size: 16, color: colorScheme.onSurfaceVariant),
                const SizedBox(width: VetTokens.spaceXs),
                Text('Ruta: ${medication.routeDisplay} • Početak: ${_formatDate(medication.startDate)}', style: textTheme.bodyMedium),
              ],
            ),
            if (medication.needsRefill || medication.refillExpired) ...[
              const SizedBox(height: VetTokens.spaceSm),
              Align(
                alignment: Alignment.centerRight,
                child: FilledButton.icon(
                  onPressed: onRefill,
                  icon: Icon(medication.refillExpired ? Icons.warning : Icons.refresh, size: 18),
                  label: Text(medication.refillExpired ? 'Nema refilla' : 'Zatraži refill (${medication.refillsRemaining} ostalo)'),
                  style: FilledButton.styleFrom(
                    backgroundColor: medication.refillExpired ? VetTokens.error : colorScheme.primary,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  String _formatDate(DateTime dt) {
    return '${dt.day}.${dt.month}.${dt.year}';
  }
}