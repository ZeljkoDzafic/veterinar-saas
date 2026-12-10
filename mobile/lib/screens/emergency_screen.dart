import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/veterinarian_api.dart';
import '../models/emergency.dart';
import '../theme/vet_tokens.dart';
import '../l10n/app_localizations.dart';

/// Hitna pomoć ekran - UVIJEK dostupan bez prijave, telefon prvak.
class EmergencyScreen extends StatefulWidget {
  const EmergencyScreen({super.key});

  @override
  State<EmergencyScreen> createState() => _EmergencyScreenState();
}

class _EmergencyScreenState extends State<EmergencyScreen> {
  final VeterinarianApi _api = VeterinarianApi();
  EmergencyResponse? _response;
  bool _loading = true;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadEmergency();
  }

  Future<void> _loadEmergency() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final response = await _api.emergencyNearby();
      if (mounted) {
        setState(() {
          _response = response;
          _loading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _error = e.toString();
          _loading = false;
        });
      }
    }
  }

  Future<void> _callPhone(String phone) async {
    final uri = Uri.parse('tel:$phone');
    if (await canLaunchUrl(uri)) {
      await launchUrl(uri);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(
        title: Text(l10n.tabEmergency),
        backgroundColor: VetTokens.emergency,
        foregroundColor: VetTokens.onEmergency,
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _loadEmergency,
            tooltip: 'Osvježi',
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null
              ? _buildError()
              : _response == null
                  ? _buildEmpty()
                  : _buildContent(l10n, colorScheme, textTheme),
    );
  }

  Widget _buildError() {
    return SingleChildScrollView(
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceLg),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.error_outline, size: 64, color: VetTokens.error),
            const SizedBox(height: VetTokens.spaceMd),
            Text(
              'Dežurne ordinacije trenutno nisu dostupne',
              style: Theme.of(context).textTheme.headlineSmall,
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Text(
              'Provjerite vezu i pokušajte ponovo. Ako je hitno, pozovite broj za svoju zemlju.',
              style: Theme.of(context).textTheme.bodyMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: VetTokens.spaceLg),
            FilledButton.icon(
              onPressed: _loadEmergency,
              icon: const Icon(Icons.refresh),
              label: const Text('Pokušaj ponovo'),
            ),
            const SizedBox(height: VetTokens.spaceXl),
            _buildNationalNumbersSection(
              Theme.of(context).colorScheme,
              Theme.of(context).textTheme,
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildEmpty() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceLg),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            const Icon(Icons.warning_amber, size: 64, color: VetTokens.warning),
            const SizedBox(height: VetTokens.spaceMd),
            Text(
              'Nema dostupnih podataka',
              style: Theme.of(context).textTheme.headlineSmall,
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Text(
              'Pokušajte osvježiti ili unesite grad ručno.',
              style: Theme.of(context).textTheme.bodyMedium,
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: VetTokens.spaceLg),
            FilledButton.icon(
              onPressed: _loadEmergency,
              icon: const Icon(Icons.refresh),
              label: const Text('Osvježi'),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildContent(AppLocalizations l10n, ColorScheme colorScheme, TextTheme textTheme) {
    return RefreshIndicator(
      onRefresh: _loadEmergency,
      child: SingleChildScrollView(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // Disclaimer banner
            Container(
              padding: const EdgeInsets.all(VetTokens.spaceMd),
              decoration: BoxDecoration(
                color: VetTokens.emergencyContainer,
                borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
                border: Border.all(color: VetTokens.emergency.withValues(alpha: 0.5)),
              ),
              child: Row(
                children: [
                  const Icon(Icons.warning_amber_rounded, color: VetTokens.emergency, size: 28),
                  const SizedBox(width: VetTokens.spaceMd),
                  Expanded(
                    child: Text(
                      l10n.emergencyDisclaimer,
                      style: textTheme.bodyMedium?.copyWith(color: VetTokens.onEmergency),
                    ),
                  ),
                ],
              ),
            ),

            const SizedBox(height: VetTokens.spaceLg),

            // Emergency practice or national number
            if (_response!.type == 'duty_practice' && _response!.practice != null)
              _buildDutyPractice(_response!.practice!, colorScheme, textTheme)
            else
              _buildNationalNumbers(colorScheme, textTheme),

            const SizedBox(height: VetTokens.spaceXl),

            // National emergency numbers reference
            _buildNationalNumbersSection(colorScheme, textTheme),

            const SizedBox(height: VetTokens.spaceXl),

            // Red flags info
            _buildRedFlagsSection(colorScheme, textTheme),
          ],
        ),
      ),
    );
  }

  Widget _buildDutyPractice(EmergencyPractice practice, ColorScheme colorScheme, TextTheme textTheme) {
    return Card(
      color: VetTokens.emergencyContainer,
      elevation: VetTokens.elevatedShadow.first.blurRadius,
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceLg),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(VetTokens.spaceSm),
                  decoration: BoxDecoration(
                    color: VetTokens.emergency,
                    borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
                  ),
                  child: const Icon(Icons.local_hospital, color: VetTokens.onEmergency, size: 28),
                ),
                const SizedBox(width: VetTokens.spaceMd),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'DEŽURNA ORDINACIJA',
                        style: textTheme.labelSmall?.copyWith(
                          color: VetTokens.emergency,
                          fontWeight: FontWeight.w700,
                          letterSpacing: 1,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        practice.name,
                        style: textTheme.headlineSmall?.copyWith(
                          color: VetTokens.onEmergency,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: VetTokens.spaceLg),
            _InfoRow(icon: Icons.location_on, label: 'Adresa', value: practice.address),
            const SizedBox(height: VetTokens.spaceSm),
            _InfoRow(
              icon: Icons.directions_car,
              label: 'Udaljenost',
              value: '${practice.distanceKm.toStringAsFixed(1)} km',
            ),
            const SizedBox(height: VetTokens.spaceSm),
            _InfoRow(
              icon: Icons.access_time,
              label: 'Dežurno',
              value: practice.dutyShift != null
                  ? '${_formatTime(practice.dutyShift!.startsAt)} – ${_formatTime(practice.dutyShift!.endsAt)}'
                  : practice.emergencyHours ?? 'Dežurstvo je aktivno',
            ),
            const SizedBox(height: VetTokens.spaceLg),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                onPressed: () => _callPhone(practice.phone),
                icon: const Icon(Icons.phone, size: 24),
                label: Text(
                  practice.phone,
                  style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w700),
                ),
                style: FilledButton.styleFrom(
                  backgroundColor: VetTokens.emergency,
                  foregroundColor: VetTokens.onEmergency,
                  padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceMd),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildNationalNumbers(ColorScheme colorScheme, TextTheme textTheme) {
    return Card(
      color: colorScheme.errorContainer,
      child: Padding(
        padding: const EdgeInsets.all(VetTokens.spaceLg),
        child: Column(
          children: [
            Icon(Icons.warning, color: colorScheme.error, size: 48),
            const SizedBox(height: VetTokens.spaceMd),
            Text(
              'Nema dežurne ordinacije u blizini',
              style: textTheme.headlineSmall?.copyWith(color: colorScheme.onErrorContainer),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: VetTokens.spaceSm),
            Text(
              'Pozovite nacionalni hitni broj:',
              style: textTheme.bodyMedium?.copyWith(color: colorScheme.onErrorContainer),
              textAlign: TextAlign.center,
            ),
            const SizedBox(height: VetTokens.spaceLg),
            if (_response!.nationalNumber != null)
              FilledButton.icon(
                onPressed: () => _callPhone(_response!.nationalNumber!),
                icon: const Icon(Icons.phone, size: 24),
                label: Text(
                  _response!.nationalNumber!,
                  style: textTheme.titleLarge?.copyWith(fontWeight: FontWeight.w700),
                ),
                style: FilledButton.styleFrom(
                  backgroundColor: colorScheme.error,
                  foregroundColor: colorScheme.onError,
                  padding: const EdgeInsets.symmetric(
                    horizontal: VetTokens.spaceXl,
                    vertical: VetTokens.spaceMd,
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Widget _buildNationalNumbersSection(ColorScheme colorScheme, TextTheme textTheme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Hitni brojevi po zemljama',
          style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600),
        ),
        const SizedBox(height: VetTokens.spaceMd),
        const _NationalNumberTile(country: 'Bosna i Hercegovina (FBiH)', number: '124'),
        const _NationalNumberTile(country: 'Republika Srpska', number: '124'),
        const _NationalNumberTile(country: 'Srbija', number: '1985'),
        const _NationalNumberTile(country: 'Crna Gora', number: '112'),
        const _NationalNumberTile(country: 'Sjeverna Makedonija', number: '194'),
        const _NationalNumberTile(country: 'Slovenija', number: '112'),
        const _NationalNumberTile(country: 'Hrvatska', number: '112'),
        const _NationalNumberTile(country: 'Europski hitni broj', number: '112'),
      ],
    );
  }

  Widget _buildRedFlagsSection(ColorScheme colorScheme, TextTheme textTheme) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          'Prepoznajte hitne simptome (Crvene zastavice)',
          style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600),
        ),
        const SizedBox(height: VetTokens.spaceMd),
        const _RedFlagTile(
          title: 'GDV (Zavrtanje želuca)',
          symptoms: 'Napuhnuti stomak, neuspješne povraćanja, bezuje, slabost',
          urgency: 'HITNO - pozovite odmah',
        ),
        const _RedFlagTile(
          title: 'Anafilaksija',
          symptoms: 'Otek lica/grla, teško disanje, pucanje, kolaps',
          urgency: 'HITNO - pozovite odmah',
        ),
        const _RedFlagTile(
          title: 'Disneja (Teško disanje)',
          symptoms: 'Otvorena usta, plavo-siva sluznica, naporano disanje',
          urgency: 'HITNO - pozovite odmah',
        ),
        const _RedFlagTile(
          title: 'Urinarni zator (mačke)',
          symptoms: 'Čežnja za uriniranjem, bol, lizanje genitalija, apstinencija',
          urgency: 'HITNO - unutar 1-2h',
        ),
        const _RedFlagTile(
          title: 'Distocija (Teški porod)',
          symptoms: 'Dugotrajan porod (>2h), plod u rodnom kanalu, materijalna slabost',
          urgency: 'HITNO - pozovite odmah',
        ),
      ],
    );
  }

  String _formatTime(DateTime dt) {
    final local = dt.toLocal();
    return '${local.hour.toString().padLeft(2, '0')}:${local.minute.toString().padLeft(2, '0')}';
  }
}

class _InfoRow extends StatelessWidget {
  const _InfoRow({required this.icon, required this.label, required this.value});

  final IconData icon;
  final String label;
  final String value;

  @override
  Widget build(BuildContext context) {
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;
    return Row(
      children: [
        Icon(icon, size: 20, color: colorScheme.onSurfaceVariant),
        const SizedBox(width: VetTokens.spaceSm),
        Text('$label: ', style: textTheme.bodyMedium?.copyWith(color: colorScheme.onSurfaceVariant)),
        Text(value, style: textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w500)),
      ],
    );
  }
}

class _NationalNumberTile extends StatelessWidget {
  const _NationalNumberTile({required this.country, required this.number});

  final String country;
  final String number;

  @override
  Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    return ListTile(
      dense: true,
      leading: const Icon(Icons.flag),
      title: Text(country, style: textTheme.bodyMedium),
      trailing: Text(
        number,
        style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600, color: VetTokens.emergency),
      ),
      onTap: () => launchUrl(Uri.parse('tel:$number')),
    );
  }
}

class _RedFlagTile extends StatelessWidget {
  const _RedFlagTile({required this.title, required this.symptoms, required this.urgency});

  final String title;
  final String symptoms;
  final String urgency;

  @override
  Widget build(BuildContext context) {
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
                const Icon(Icons.flag, color: VetTokens.emergency, size: 20),
                const SizedBox(width: VetTokens.spaceSm),
                Expanded(
                  child: Text(title, style: textTheme.titleMedium?.copyWith(fontWeight: FontWeight.w600)),
                ),
              ],
            ),
            const SizedBox(height: VetTokens.spaceXs),
            Text(symptoms, style: textTheme.bodyMedium),
            const SizedBox(height: VetTokens.spaceXs),
            Text(
              urgency,
              style: textTheme.labelMedium?.copyWith(
                color: VetTokens.emergency,
                fontWeight: FontWeight.w700,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
