import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/animal.dart';
import '../../models/medication.dart';
import '../../models/vaccination.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'owner_home_screen.dart';
import 'pet_qr_screen.dart';

class PetRecord {
  const PetRecord({required this.vaccinations, required this.dewormings, required this.weights, required this.medications});

  final List<Vaccination> vaccinations;
  final List<Deworming> dewormings;
  final List<WeightEntry> weights;
  final List<Medication> medications;

  /// Portal vraća vakcinacije, dehelmintizacije i lijekove za SVE ljubimce vlasnika sa imenom
  /// životinje (ne sa id-em), pa se ovdje filtrira po imenu.
  static Future<PetRecord> load(PortalApi api, Animal pet) async {
    final List<Object> r = await Future.wait<Object>(<Future<Object>>[
      api.getVaccinations(),
      api.getDewormings(),
      api.getWeights(pet.id),
      api.getMedications(),
    ]);
    bool mine(String? name) => name == null || name == pet.name;
    return PetRecord(
      vaccinations: (r[0] as List<Vaccination>).where((Vaccination v) => mine(v.animal)).toList(),
      dewormings: (r[1] as List<Deworming>).where((Deworming d) => mine(d.animal)).toList(),
      weights: r[2] as List<WeightEntry>,
      medications: (r[3] as List<Medication>).where((Medication m) => mine(m.animal)).toList(),
    );
  }
}

/// Karton ljubimca: ID kartica, upozorenja, vakcinacije, dehelmintizacije, težina, lijekovi.
class PetDetailScreen extends StatelessWidget {
  const PetDetailScreen({super.key, required this.animal});

  final Animal animal;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return Scaffold(
      appBar: AppBar(title: Text(animal.name), actions: <Widget>[
        IconButton(
          icon: const Icon(Icons.qr_code_2_rounded),
          tooltip: l10n.qrProfile,
          onPressed: () => Navigator.of(context).push(MaterialPageRoute<void>(
            builder: (BuildContext _) => OwnerScopeBridge(from: context, child: PetQrScreen(animal: animal)),
          )),
        ),
      ]),
      body: AsyncSection<PetRecord>(
        load: (PortalApi api) => PetRecord.load(api, animal),
        builder: (BuildContext context, PetRecord rec) {
          final DateTime now = DateTime.now();
          return ListView(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            children: <Widget>[
              PetIdCard(animal: animal),
              if (animal.medicalAlerts.isNotEmpty) ...<Widget>[
                SectionTitle(l10n.petAlerts),
                Wrap(
                  spacing: VetTokens.spaceSm,
                  runSpacing: VetTokens.spaceSm,
                  children: <Widget>[
                    for (final String a in animal.medicalAlerts)
                      Chip(
                        avatar: Icon(Icons.warning_amber_rounded, size: 18, color: theme.colorScheme.tertiary),
                        label: Text(a),
                        backgroundColor: theme.colorScheme.tertiaryContainer,
                      ),
                  ],
                ),
              ],
              SectionTitle(l10n.sectionVaccinations),
              if (rec.vaccinations.isEmpty) Text(l10n.noVaccinations),
              for (final Vaccination v in rec.vaccinations) _vaccination(l10n, v, now),
              SectionTitle(l10n.sectionDewormings),
              if (rec.dewormings.isEmpty) Text(l10n.noDewormings),
              for (final Deworming d in rec.dewormings)
                DateRibbon(
                  date: d.nextDueAt ?? d.administeredAt,
                  title: d.productName ?? l10n.sectionDewormings,
                  subtitle: d.administeredAt == null ? null : l10n.administeredOn(fmtDate(d.administeredAt)),
                  trailing: d.nextDueAt == null ? null : l10n.nextDueOn(fmtDate(d.nextDueAt)),
                ),
              SectionTitle(l10n.sectionWeights),
              if (rec.weights.isEmpty) Text(l10n.noWeights) else WeightChart(entries: rec.weights),
              SectionTitle(l10n.sectionMedications),
              if (rec.medications.isEmpty) Text(l10n.noMedications),
              for (final Medication m in rec.medications)
                Card(
                  margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
                  child: ListTile(
                    title: Text(m.name),
                    subtitle: Text(<String?>[m.dose, m.frequency, m.duration, m.instructions].whereType<String>().where((String e) => e.isNotEmpty).join(' · ')),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }

  Widget _vaccination(AppLocalizations l10n, Vaccination v, DateTime now) {
    final Color? accent = v.isOverdue ? VetTokens.error : (v.isDue ? VetTokens.warning : null);
    final String? flag = v.isOverdue ? l10n.overdueLabel : (v.isDue ? l10n.dueSoonLabel : null);
    return DateRibbon(
      date: v.nextDueAt ?? v.administeredAt,
      title: v.vaccine ?? l10n.sectionVaccinations,
      subtitle: <String?>[
        if (v.administeredAt != null) l10n.administeredOn(fmtDate(v.administeredAt)),
        if (v.adverseReaction != null) l10n.adverseReaction(v.adverseReaction!),
      ].whereType<String>().join(' · '),
      trailing: v.nextDueAt == null ? null : '${l10n.nextDueOn(fmtDate(v.nextDueAt))}${flag == null ? '' : ' · $flag'}',
      accent: accent,
    );
  }
}

/// Mali linijski grafikon težine (najstarije lijevo), sa zadnjom vrijednošću iznad.
class WeightChart extends StatelessWidget {
  const WeightChart({super.key, required this.entries});

  final List<WeightEntry> entries;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    // Server vraća od najnovije; za crtanje ide hronološki.
    final List<WeightEntry> chrono = entries.reversed.toList();
    final WeightEntry latest = entries.first;
    return Container(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      decoration: BoxDecoration(
        color: theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
        border: Border.all(color: theme.colorScheme.outlineVariant),
      ),
      child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
        Text('${l10n.weightKg(fmtKg(latest.weightKg))}  ·  ${fmtDate(latest.recordedAt)}', style: theme.textTheme.titleSmall),
        const SizedBox(height: VetTokens.spaceSm),
        if (chrono.length > 1)
          SizedBox(
            height: 72,
            width: double.infinity,
            child: CustomPaint(painter: _WeightPainter(chrono.map((WeightEntry e) => e.weightKg).toList(), theme.colorScheme.primary)),
          ),
      ]),
    );
  }
}

class _WeightPainter extends CustomPainter {
  _WeightPainter(this.values, this.color);

  final List<double> values;
  final Color color;

  @override
  void paint(Canvas canvas, Size size) {
    final double lo = values.reduce((double a, double b) => a < b ? a : b);
    final double hi = values.reduce((double a, double b) => a > b ? a : b);
    final double span = (hi - lo) == 0 ? 1 : hi - lo;
    final Path path = Path();
    final Paint dot = Paint()..color = color;
    for (int i = 0; i < values.length; i++) {
      final double x = values.length == 1 ? 0 : size.width * i / (values.length - 1);
      final double y = size.height - 6 - (size.height - 12) * (values[i] - lo) / span;
      i == 0 ? path.moveTo(x, y) : path.lineTo(x, y);
      canvas.drawCircle(Offset(x, y), 3, dot);
    }
    canvas.drawPath(path, Paint()..color = color..style = PaintingStyle.stroke..strokeWidth = 2..strokeCap = StrokeCap.round..strokeJoin = StrokeJoin.round);
  }

  @override
  bool shouldRepaint(_WeightPainter old) => old.values != values || old.color != color;
}
