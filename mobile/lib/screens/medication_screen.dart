// Placeholder za MedicationScreen
import 'package:flutter/material.dart';
import '../../models/medication.dart';
import '../../theme/vet_tokens.dart';
import '../../l10n/app_localizations.dart';

class MedicationScreen extends StatelessWidget {
  const MedicationScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context)!;
    return Scaffold(
      appBar: AppBar(title: Text(l10n.myMedications)),
      body: Center(
        child: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Icon(Icons.medication, size: 64, color: Theme.of(context).colorScheme.primary),
            const SizedBox(height: VetTokens.spaceMd),
            Text(l10n.noMedications, style: Theme.of(context).textTheme.headlineSmall),
            const SizedBox(height: VetTokens.spaceSm),
            Text('Lijekovi će se pojaviti ovdje kada ih ordinacija evidentira.', textAlign: TextAlign.center),
          ],
        ),
      ),
    );
  }
}