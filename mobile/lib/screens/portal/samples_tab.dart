import 'package:flutter/material.dart';

import '../../api/portal_api.dart';
import '../../l10n/app_localizations.dart';
import '../../models/lab_sample.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../util/labels.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_widgets.dart';
import 'owner_home_screen.dart';
import 'sample_detail_screen.dart';

/// Uzorci predati na analizu (vidljivi tek kad ih veterinar oslobodi).
class SamplesTab extends StatelessWidget {
  const SamplesTab({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ThemeData theme = Theme.of(context);
    return AsyncSection<List<LabSample>>(
      load: (PortalApi api) => api.getSamples(),
      builder: (BuildContext context, List<LabSample> samples) {
        if (samples.isEmpty) return SilhouetteEmpty(title: l10n.noSamples, message: l10n.noSamplesMessage);
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: samples.length,
          itemBuilder: (BuildContext context, int i) {
            final LabSample s = samples[i];
            return Card(
              margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
              child: InkWell(
                borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
                onTap: () => Navigator.of(context).push(MaterialPageRoute<void>(
                  builder: (BuildContext _) => OwnerScopeBridge(from: context, child: SampleDetailScreen(sampleId: s.id, preview: s)),
                )),
                child: Padding(
                  padding: const EdgeInsets.all(VetTokens.spaceMd),
                  child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: <Widget>[
                    Row(children: <Widget>[
                      Expanded(child: Text(s.sampleCode ?? '—', style: theme.textTheme.titleMedium)),
                      SampleStatusChip(status: s.status),
                    ]),
                    const SizedBox(height: 4),
                    Text(<String?>[s.subject, s.sampleType].whereType<String>().join(' · '), style: theme.textTheme.bodyMedium),
                    Text('${l10n.collectedAtLabel}: ${fmtDate(s.collectedAt)}', style: theme.textTheme.bodySmall),
                    if (s.hasAbnormalResults)
                      Padding(
                        padding: const EdgeInsets.only(top: 6),
                        child: Row(children: <Widget>[
                          const Icon(Icons.error_outline_rounded, size: 16, color: VetTokens.withdrawalActive),
                          const SizedBox(width: 4),
                          Text(l10n.hasAbnormalBadge, style: theme.textTheme.labelMedium?.copyWith(color: VetTokens.withdrawalActive, fontWeight: FontWeight.w700)),
                        ]),
                      ),
                  ]),
                ),
              ),
            );
          },
        );
      },
    );
  }
}

class SampleStatusChip extends StatelessWidget {
  const SampleStatusChip({super.key, required this.status});

  final String status;

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    final ColorScheme cs = Theme.of(context).colorScheme;
    final bool done = status == 'completed';
    final bool cancelled = status == 'cancelled';
    final Color bg = done ? VetTokens.success.withValues(alpha: 0.15) : (cancelled ? cs.surfaceContainerHighest : cs.primaryContainer);
    final Color fg = done ? VetTokens.success : (cancelled ? cs.onSurfaceVariant : cs.onPrimaryContainer);
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
      child: Text(sampleStatusLabel(l10n, status), style: Theme.of(context).textTheme.labelSmall?.copyWith(color: fg, fontWeight: FontWeight.w700)),
    );
  }
}
