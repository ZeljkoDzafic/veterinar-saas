// Placeholder za VaccinationScreen
import 'package:flutter/material.dart';
import '../../models/vaccination.dart';
import '../../theme/vet_tokens.dart';
import '../../l10n/app_localizations.dart';

class VaccinationScreen extends StatelessWidget {
  final Vaccination vaccination;

  const VaccinationScreen({super.key, required this.vaccination});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    final colorScheme = Theme.of(context).colorScheme;
    final textTheme = Theme.of(context).textTheme;

    return Scaffold(
      appBar: AppBar(title: Text(vaccination.vaccineName)),
      body: ListView(
        padding: const EdgeInsets.all(VetTokens.spaceMd),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(VetTokens.spaceMd),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text('Certifikat vakcinacije', style: textTheme.titleMedium),
                  const SizedBox(height: VetTokens.spaceMd),
                  _DetailRow(label: 'Životinja', value: vaccination.animalName),
                  _DetailRow(label: 'Vakcina', value: vaccination.vaccineName),
                  _DetailRow(label: 'Proizvođač', value: vaccination.manufacturer),
                  _DetailRow(label: 'Batch', value: vaccination.batchNumber),
                  _DetailRow(label: 'Rok trajanja', value: _formatDate(vaccination.expiryDate)),
                  _DetailRow(label: 'Aplikacija', value: vaccination.routeDisplay),
                  if (vaccination.site != null)
                    _DetailRow(label: 'Mjesto', value: vaccination.site!),
                  _DetailRow(label: 'Datum', value: _formatDateTime(vaccination.administeredAt)),
                  if (vaccination.nextDueDate != null)
                    _DetailRow(label: 'Sljedeći rok', value: _formatDate(vaccination.nextDueDate!)),
                  _DetailRow(label: 'Veterinarian', value: vaccination.veterinarianName),
                  _DetailRow(label: 'Ordinacija', value: vaccination.practiceName),
                ],
              ),
            ),
          ),
          const SizedBox(height: VetTokens.spaceLg),
          Row(
            children: [
              Expanded(
                child: OutlinedButton.icon(
                  onPressed: () {
                    // TODO: Preuzmi PDF
                  },
                  icon: const Icon(Icons.download),
                  label: Text(l10n.downloadCertificate),
                ),
              ),
              const SizedBox(width: VetTokens.spaceMd),
              Expanded(
                child: FilledButton.icon(
                  onPressed: () {
                    // TODO: Share certifikat
                  },
                  icon: const Icon(Icons.share),
                  label: Text(l10n.shareCertificate),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  String _formatDate(DateTime dt) => '${dt.day}.${dt.month}.${dt.year}';
  String _formatDateTime(DateTime dt) => '${dt.day}.${dt.month}.${dt.year} ${dt.hour.toString().padLeft(2, '0')}:${dt.minute.toString().padLeft(2, '0')}';
}

class _DetailRow extends StatelessWidget {
  const _DetailRow({required this.label, required this.value});
  final String label; final String value;
  @override Widget build(BuildContext context) {
    final textTheme = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: VetTokens.spaceXs),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(width: 120, child: Text(label, style: textTheme.bodyMedium?.copyWith(color: Theme.of(context).colorScheme.onSurfaceVariant))),
          Expanded(child: Text(value, style: textTheme.bodyMedium?.copyWith(fontWeight: FontWeight.w500))),
        ],
      ),
    );
  }
}