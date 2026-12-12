import 'package:flutter/material.dart';

import '../api/veterinarian_api.dart';
import '../models/practice_search_item.dart';
import '../theme/vet_tokens.dart';
import '../widgets/vet_widgets.dart';
import '../l10n/app_localizations.dart';
import 'directory_bih_screen.dart';
import 'practice_detail_screen.dart';

/// Direktorijum ordinacija sa filtriranjem po vrsti životinje, usluzi, lokaciji.
class DirectoryScreen extends StatefulWidget {
  const DirectoryScreen({super.key});

  @override
  State<DirectoryScreen> createState() => _DirectoryScreenState();
}

class _DirectoryScreenState extends State<DirectoryScreen> {
  final VeterinarianApi _api = VeterinarianApi();
  final TextEditingController _cityController = TextEditingController();
  final List<PracticeSearchItem> _practices = [];
  bool _loading = false;
  bool _hasMore = true;
  int _page = 1;

  // Filteri
  String? _selectedSpecies;
  String? _selectedService;
  String? _selectedLanguage;
  bool _openNow = false;
  bool _emergency = false;

  static const List<String> _speciesList = [
    'CANINE', 'FELINE', 'EQUINE', 'BOVINE', 'AVIAN', 'REPTILE', 'SMALL_MAMMAL', 'EXOTIC', 'WILDLIFE'
  ];

  @override
  void initState() {
    super.initState();
    _loadPractices();
  }

  @override
  void dispose() {
    _cityController.dispose();
    super.dispose();
  }

  Future<void> _loadPractices({bool refresh = false}) async {
    if (_loading) return;
    if (refresh) {
      _page = 1;
      _practices.clear();
      _hasMore = true;
    }
    if (!_hasMore) return;

    setState(() => _loading = true);

    try {
      final practices = await _api.searchPractices(
        city: _cityController.text.trim().isEmpty ? null : _cityController.text.trim(),
        species: _selectedSpecies,
        service: _selectedService,
        language: _selectedLanguage,
        openNow: _openNow ? true : null,
        emergency: _emergency ? true : null,
        page: _page,
      );

      if (mounted) {
        setState(() {
          _practices.addAll(practices);
          _hasMore = practices.length >= 20;
          _page++;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() => _loading = false);
        _showError('Greška pri učitavanju: $e');
      }
    }
  }

  void _showError(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: VetTokens.error),
    );
  }

  void _onFilterChanged() {
    _loadPractices(refresh: true);
  }

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    final TextTheme textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.tabPractices),
        actions: [
          IconButton(
            icon: const Icon(Icons.menu_book_outlined),
            tooltip: l10n.directoryBihTitle,
            onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(builder: (BuildContext _) => const DirectoryBihScreen())),
          ),
          IconButton(
            icon: const Icon(Icons.filter_list),
            onPressed: _showFilterBottomSheet,
            tooltip: 'Filteri',
          ),
        ],
      ),
      body: Column(
        children: [
          // Search bar
          Padding(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            child: TextField(
              controller: _cityController,
              decoration: InputDecoration(
                hintText: l10n.searchPlaceholder,
                prefixIcon: const Icon(Icons.search),
                suffixIcon: _cityController.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.clear),
                        onPressed: () {
                          _cityController.clear();
                          _onFilterChanged();
                        },
                      )
                    : null,
              ),
              onSubmitted: (_) => _onFilterChanged(),
              onChanged: (_) => setState(() {}),
            ),
          ),

          // Active filters chips
          if (_hasActiveFilters)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceMd),
              child: Wrap(
                spacing: VetTokens.spaceXs,
                runSpacing: VetTokens.spaceXs,
                children: _buildFilterChips(),
              ),
            ),

          // Species filter scroll
          SizedBox(
            height: 56,
            child: ListView.builder(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceMd),
              itemCount: _speciesList.length,
              itemBuilder: (context, index) {
                final species = _speciesList[index];
                return Padding(
                  padding: const EdgeInsets.only(right: VetTokens.spaceXs),
                  child: SpeciesFilterChip(
                    speciesCode: species,
                    isSelected: _selectedSpecies == species,
                    onTap: () {
                      setState(() {
                        _selectedSpecies = _selectedSpecies == species ? null : species;
                      });
                      _onFilterChanged();
                    },
                  ),
                );
              },
            ),
          ),

          // Results list
          Expanded(
            child: _buildResultsList(l10n, colorScheme, textTheme),
          ),
        ],
      ),
    );
  }

  bool get _hasActiveFilters =>
      _selectedSpecies != null ||
      _selectedService != null ||
      _selectedLanguage != null ||
      _openNow ||
      _emergency;

  List<Widget> _buildFilterChips() {
    final chips = <Widget>[];

    if (_selectedSpecies != null) {
      chips.add(_FilterChip(
        label: _speciesDisplayName(_selectedSpecies!),
        onDeleted: () => setState(() => _selectedSpecies = null),
      ));
    }
    if (_selectedService != null) {
      chips.add(_FilterChip(
        label: _serviceDisplayName(_selectedService!),
        onDeleted: () => setState(() => _selectedService = null),
      ));
    }
    if (_selectedLanguage != null) {
      chips.add(_FilterChip(
        label: _selectedLanguage!.toUpperCase(),
        onDeleted: () => setState(() => _selectedLanguage = null),
      ));
    }
    if (_openNow) {
      chips.add(_FilterChip(
        label: 'Otvoreno sada',
        onDeleted: () => setState(() => _openNow = false),
      ));
    }
    if (_emergency) {
      chips.add(_FilterChip(
        label: 'Hitna pomoć',
        onDeleted: () => setState(() => _emergency = false),
      ));
    }

    return chips;
  }

  Widget _buildResultsList(AppLocalizations l10n, ColorScheme colorScheme, TextTheme textTheme) {
    if (_loading && _practices.isEmpty) {
      return const Center(child: CircularProgressIndicator());
    }

    if (_practices.isEmpty) {
      return EmptyState(
        icon: Icons.search_off,
        title: 'Nema rezultata',
        message: 'Pokušajte promijeniti filtere ili pretražiti drugi grad.',
        actionLabel: 'Očisti filtere',
        onAction: () {
          setState(() {
            _selectedSpecies = null;
            _selectedService = null;
            _selectedLanguage = null;
            _openNow = false;
            _emergency = false;
          });
          _onFilterChanged();
        },
      );
    }

    return NotificationListener<ScrollNotification>(
      onNotification: (notification) {
        if (notification.metrics.pixels >= notification.metrics.maxScrollExtent - 200) {
          _loadPractices();
        }
        return true;
      },
      child: ListView.builder(
        padding: const EdgeInsets.only(bottom: VetTokens.spaceXl),
        itemCount: _practices.length + (_hasMore ? 1 : 0),
        itemBuilder: (context, index) {
          if (index == _practices.length) {
            return const Padding(
              padding: EdgeInsets.all(VetTokens.spaceMd),
              child: Center(child: CircularProgressIndicator()),
            );
          }

          final practice = _practices[index];
          return PracticeCard(
            name: practice.name,
            address: practice.address,
            city: practice.city,
            distanceKm: practice.distanceKm,
            phone: practice.phone,
            nextAvailableSlot: practice.nextAvailableSlot,
            species: practice.species,
            languages: practice.languages,
            rating: practice.rating,
            reviewCount: practice.reviewCount,
            sponsored: practice.sponsored,
            onTap: () => Navigator.push(
              context,
              MaterialPageRoute(
                builder: (_) => PracticeDetailScreen(practice: practice),
              ),
            ),
          );
        },
      ),
    );
  }

  void _showFilterBottomSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      builder: (context) => _FilterBottomSheet(
        selectedService: _selectedService,
        selectedLanguage: _selectedLanguage,
        openNow: _openNow,
        emergency: _emergency,
        onServiceChanged: (v) => setState(() => _selectedService = v),
        onLanguageChanged: (v) => setState(() => _selectedLanguage = v),
        onOpenNowChanged: (v) => setState(() => _openNow = v),
        onEmergencyChanged: (v) => setState(() => _emergency = v),
        onApply: _onFilterChanged,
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

  String _serviceDisplayName(String code) {
    const Map<String, String> names = {
      'consultation': 'Pregled',
      'vaccination': 'Vakcinacija',
      'surgery': 'Kirurgija',
      'hospitalization': 'Hospitalizacija',
      'emergency': 'Hitna pomoć',
      'imaging': 'Imaging',
      'dental': 'Stomatologija',
      'lab': 'Laboratorij',
      'telemedicine': 'Telemedicina',
      'euthanasia': 'Eutanazija',
    };
    return names[code] ?? code;
  }
}

class _FilterChip extends StatelessWidget {
  const _FilterChip({required this.label, required this.onDeleted});

  final String label;
  final VoidCallback onDeleted;

  @override
  Widget build(BuildContext context) {
    final ColorScheme colorScheme = Theme.of(context).colorScheme;
    return InputChip(
      label: Text(label),
      onDeleted: onDeleted,
      deleteIconColor: colorScheme.onSurfaceVariant,
      backgroundColor: colorScheme.primaryContainer.withValues(alpha: 0.3),
      side: BorderSide(color: colorScheme.primary.withValues(alpha: 0.5)),
    );
  }
}

class _FilterBottomSheet extends StatefulWidget {
  const _FilterBottomSheet({
    required this.selectedService,
    required this.selectedLanguage,
    required this.openNow,
    required this.emergency,
    required this.onServiceChanged,
    required this.onLanguageChanged,
    required this.onOpenNowChanged,
    required this.onEmergencyChanged,
    required this.onApply,
  });

  final String? selectedService;
  final String? selectedLanguage;
  final bool openNow;
  final bool emergency;
  final ValueChanged<String?> onServiceChanged;
  final ValueChanged<String?> onLanguageChanged;
  final ValueChanged<bool> onOpenNowChanged;
  final ValueChanged<bool> onEmergencyChanged;
  final VoidCallback onApply;

  @override
  State<_FilterBottomSheet> createState() => _FilterBottomSheetState();
}

class _FilterBottomSheetState extends State<_FilterBottomSheet> {
  late String? _selectedService;
  late String? _selectedLanguage;
  late bool _openNow;
  late bool _emergency;

  static const List<String> _services = [
    'consultation', 'vaccination', 'surgery', 'hospitalization', 'emergency', 'imaging', 'dental', 'lab', 'telemedicine', 'euthanasia'
  ];

  static const List<String> _languages = ['bs', 'sr', 'hr', 'en', 'de', 'it', 'tr'];

  @override
  void initState() {
    super.initState();
    _selectedService = widget.selectedService;
    _selectedLanguage = widget.selectedLanguage;
    _openNow = widget.openNow;
    _emergency = widget.emergency;
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;

    return DraggableScrollableSheet(
      initialChildSize: 0.6,
      maxChildSize: 0.9,
      minChildSize: 0.4,
      expand: false,
      builder: (context, scrollController) {
        return Container(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(l10n.filterSpecies, style: Theme.of(context).textTheme.titleLarge),
                  TextButton(
                    onPressed: () {
                      setState(() {
                        _selectedService = null;
                        _selectedLanguage = null;
                        _openNow = false;
                        _emergency = false;
                      });
                    },
                    child: const Text('Očisti sve'),
                  ),
                ],
              ),
              const SizedBox(height: VetTokens.spaceMd),
              Expanded(
                child: ListView(
                  controller: scrollController,
                  children: [
                    // Usluga
                    Text('Usluga', style: Theme.of(context).textTheme.titleMedium),
                    Wrap(
                      spacing: VetTokens.spaceXs,
                      runSpacing: VetTokens.spaceXs,
                      children: _services.map((s) => FilterChip(
                        label: Text(_serviceDisplayName(s)),
                        selected: _selectedService == s,
                        onSelected: (v) => setState(() => _selectedService = v ? s : null),
                      )).toList(),
                    ),
                    const SizedBox(height: VetTokens.spaceLg),

                    // Jezik
                    Text('Jezik usluge', style: Theme.of(context).textTheme.titleMedium),
                    Wrap(
                      spacing: VetTokens.spaceXs,
                      runSpacing: VetTokens.spaceXs,
                      children: _languages.map((l) => FilterChip(
                        label: Text(l.toUpperCase()),
                        selected: _selectedLanguage == l,
                        onSelected: (v) => setState(() => _selectedLanguage = v ? l : null),
                      )).toList(),
                    ),
                    const SizedBox(height: VetTokens.spaceLg),

                    // Toggle opcije
                    SwitchListTile(
                      title: const Text('Otvoreno sada'),
                      value: _openNow,
                      onChanged: (v) => setState(() => _openNow = v),
                    ),
                    SwitchListTile(
                      title: const Text('Sa hitnom pomoću'),
                      value: _emergency,
                      onChanged: (v) => setState(() => _emergency = v),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: VetTokens.spaceMd),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: () {
                    widget.onServiceChanged(_selectedService);
                    widget.onLanguageChanged(_selectedLanguage);
                    widget.onOpenNowChanged(_openNow);
                    widget.onEmergencyChanged(_emergency);
                    widget.onApply();
                    Navigator.pop(context);
                  },
                  child: Text(l10n.save),
                ),
              ),
            ],
          ),
        );
      },
    );
  }

  String _serviceDisplayName(String code) {
    const Map<String, String> names = {
      'consultation': 'Pregled',
      'vaccination': 'Vakcinacija',
      'surgery': 'Kirurgija',
      'hospitalization': 'Hospitalizacija',
      'emergency': 'Hitna pomoć',
      'imaging': 'Imaging',
      'dental': 'Stomatologija',
      'lab': 'Laboratorij',
      'telemedicine': 'Telemedicina',
      'euthanasia': 'Eutanazija',
    };
    return names[code] ?? code;
  }
}