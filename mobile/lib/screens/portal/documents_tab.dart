import 'package:flutter/material.dart';

import '../../l10n/app_localizations.dart';
import '../../models/owner_document.dart';
import '../../theme/vet_tokens.dart';
import '../../util/format.dart';
import '../../widgets/async_section.dart';
import '../../widgets/owner_scope.dart';
import '../../widgets/owner_widgets.dart';

/// Dokumenti koje je veterinar podijelio sa vlasnikom (PDF nalazi, potvrde...).
class DocumentsTab extends StatelessWidget {
  const DocumentsTab({super.key});

  @override
  Widget build(BuildContext context) {
    final AppLocalizations l10n = AppLocalizations.of(context)!;
    return AsyncSection<List<OwnerDocument>>(
      load: (api) => api.getDocuments(),
      builder: (BuildContext context, List<OwnerDocument> docs) {
        if (docs.isEmpty) return SilhouetteEmpty(title: l10n.noDocuments, message: l10n.noDocumentsMessage);
        return ListView.builder(
          padding: const EdgeInsets.all(VetTokens.spaceMd),
          itemCount: docs.length,
          itemBuilder: (BuildContext context, int i) {
            final OwnerDocument d = docs[i];
            return Card(
              margin: const EdgeInsets.only(bottom: VetTokens.spaceSm),
              child: ListTile(
                leading: Icon(d.isPdf ? Icons.picture_as_pdf_outlined : Icons.insert_drive_file_outlined),
                title: Text(d.name ?? '—'),
                subtitle: Text(<String?>[d.type, fmtDate(d.createdAt)].whereType<String>().join(' · ')),
                trailing: const Icon(Icons.open_in_new_rounded),
                onTap: () => openOwnerDocument(context, d.id, d.name ?? 'dokument', d.mimeType),
              ),
            );
          },
        );
      },
    );
  }
}

/// Preuzmi dokument i otvori ga sistemskim pregledom; greška ide u SnackBar.
Future<void> openOwnerDocument(BuildContext context, String id, String name, String? mimeType, {String? failedText}) async {
  final OwnerScope scope = OwnerScope.of(context);
  final ScaffoldMessengerState messenger = ScaffoldMessenger.of(context);
  final AppLocalizations l10n = AppLocalizations.of(context)!;
  try {
    final bytes = await scope.api.downloadDocument(id);
    await scope.opener.open(name, bytes, mimeType: mimeType);
  } catch (_) {
    messenger.showSnackBar(SnackBar(content: Text(failedText ?? l10n.documentOpenFailed)));
  }
}
