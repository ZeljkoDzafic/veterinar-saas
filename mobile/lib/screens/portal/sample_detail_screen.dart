import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/lab_sample.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'documents_tab.dart';
import 'samples_tab.dart';

/// Detalj uzorka: status, laboratorij, rezultati sa referentnim vrijednostima i zastavicama,
/// napomena veterinara i PDF nalaz. Rezultati su informativni, ne dijagnoza.
class SampleDetailScreen extends StatelessWidget {
  const SampleDetailScreen({super.key, required this.sampleId, this.preview});

  final String sampleId;
  final LabSample? preview;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(preview?.sampleCode ?? '')),
      body: AsyncSection<LabSample>(
        load: (PortalApi api) => api.getSample(sampleId),
        builder: (BuildContext context, LabSample s) => SampleDetailView(sample: s),
      ),
    );
  }
}

class SampleDetailView extends StatelessWidget {
  const SampleDetailView({super.key, required this.sample});

  final LabSample sample;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    final LabSample s = sample;
    final int abnormal = s.results.where((LabResultRow r) => r.isAbnormal).length;
    final List<MapEntry<String, String?>> info = <MapEntry<String, String?>>[
      MapEntry<String, String?>(l10n.sampleSubject, s.subject),
      MapEntry<String, String?>(l10n.sampleTypeLabel, s.sampleType),
      MapEntry<String, String?>(l10n.collectedAtLabel, s.collectedAt == null ? null : fmtDate(s.collectedAt)),
      MapEntry<String, String?>(l10n.collectedByLabel, s.collectedBy),
      MapEntry<String, String?>(l10n.testsRequestedLabel, s.testsRequested.isEmpty ? null : s.testsRequested.join(', ')),
      MapEntry<String, String?>(l10n.externalLabLabel, s.externalLabName),
      MapEntry<String, String?>(l10n.sentToLabLabel, s.sentToLabAt == null ? null : fmtDate(s.sentToLabAt)),
      MapEntry<String, String?>(l10n.reportedAtLabel, s.reportedAt == null ? null : fmtDate(s.reportedAt)),
    ].where((MapEntry<String, String?> e) => e.value != null).toList();

    return ListView(
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      children: <Widget>[
        Row(children: <Widget>[
          Expanded(child: Text(s.sampleCode ?? '—', style: theme.textTheme.headlineSmall)),
          SampleStatusChip(status: s.status),
        ]),
        const SizedBox(height: VetTokens.spaceSm),
        for (final MapEntry<String, String?> e in info)
          Padding(
            padding: const EdgeInsets.symmetric(vertical: 2),
            child: Row(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
              SizedBox(width: 130, child: Text(e.key, style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant))),
              Expanded(child: Text(e.value!, style: theme.textTheme.bodyMedium)),
            ]),
          ),
        if (s.hasPdf && s.documentId != null) ...<Widget>[
          const SizedBox(height: VetTokens.spaceMd),
          FilledButton.icon(
            onPressed: () => openOwnerDocument(
              context,
              s.documentId!,
              'nalaz-${s.sampleCode ?? s.id}.pdf',
              'application/pdf',
              failedText: l10n.pdfOpenFailed,
            ),
            icon: const Icon(Icons.picture_as_pdf_outlined),
            label: Text(l10n.downloadPdfReport),
          ),
        ],
        SectionTitle(l10n.resultsTitle),
        if (!s.isCompleted || s.results.isEmpty)
          Text(l10n.resultsPending, style: theme.textTheme.bodyMedium)
        else ...<Widget>[
          Container(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
            decoration: BoxDecoration(
              color: (abnormal > 0 ? VetTokens.withdrawalActive : VetTokens.success).withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(VetTokens.radiusLarge),
            ),
            child: Row(children: <Widget>[
              Icon(abnormal > 0 ? Icons.error_outline_rounded : Icons.check_circle_outline_rounded, color: abnormal > 0 ? VetTokens.withdrawalActive : VetTokens.success),
              const SizedBox(width: VetTokens.spaceSm),
              Expanded(child: Text(abnormal > 0 ? l10n.abnormalSummary(abnormal) : l10n.allResultsNormal, style: theme.textTheme.titleSmall)),
            ]),
          ),
          for (final LabResultRow r in s.results) _ResultTile(row: r),
        ],
        if (s.veterinarianNote != null) ...<Widget>[
          SectionTitle(l10n.vetNoteTitle),
          Container(
            padding: const EdgeInsets.all(VetTokens.spaceMd),
            decoration: BoxDecoration(color: theme.colorScheme.secondaryContainer, borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
            child: Text(s.veterinarianNote!, style: theme.textTheme.bodyMedium?.copyWith(color: theme.colorScheme.onSecondaryContainer)),
          ),
        ],
        const SizedBox(height: VetTokens.spaceMd),
        Row(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
          Icon(Icons.info_outline_rounded, size: 18, color: theme.colorScheme.onSurfaceVariant),
          const SizedBox(width: VetTokens.spaceSm),
          Expanded(child: Text(s.disclaimer ?? l10n.resultsDisclaimerFixed, style: theme.textTheme.bodySmall)),
        ]),
      ],
    );
  }
}

class _ResultTile extends StatelessWidget {
  const _ResultTile({required this.row});

  final LabResultRow row;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    final Color flagColor = VetTokens.labFlagColors[row.flag] ?? theme.colorScheme.outline;
    final String value = <String?>[row.value, row.unit].whereType<String>().join(' ');
    return Container(
      margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
      padding: const EdgeInsets.all(VetTokens.spaceMd),
      decoration: BoxDecoration(
        color: row.isAbnormal ? flagColor.withValues(alpha: 0.08) : theme.colorScheme.surface,
        borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
        border: Border.all(color: row.isAbnormal ? flagColor.withValues(alpha: 0.6) : theme.colorScheme.outlineVariant, width: row.isCritical ? 2 : 1),
      ),
      child: Row(children: <Widget>[
        Expanded(
          child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
            Text(row.name, style: theme.textTheme.titleSmall),
            const SizedBox(height: 2),
            Text(value.isEmpty ? '—' : value, style: theme.textTheme.titleMedium?.copyWith(color: row.isAbnormal ? flagColor : null)),
            if (row.referenceRange != null)
              Text('${l10n.resultReference}: ${row.referenceRange}', style: theme.textTheme.bodySmall?.copyWith(color: theme.colorScheme.onSurfaceVariant)),
          ]),
        ),
        if (row.flag != null) FlagChip(flag: row.flag),
      ]),
    );
  }
}
