import 'dart:io';
import 'dart:typed_data';

import 'package:open_filex/open_filex.dart';
import 'package:path_provider/path_provider.dart';

/// Snima bajtove (PDF nalaz, dokument, ICS) u PRIVREMENI direktorij aplikacije i otvara ih
/// sistemskim pregledom. Zdravstveni podaci ne idu u javne foldere; sistem briše cache.
abstract class FileOpener {
  Future<void> open(String fileName, Uint8List bytes, {String? mimeType});
}

class SystemFileOpener implements FileOpener {
  const SystemFileOpener();

  @override
  Future<void> open(String fileName, Uint8List bytes, {String? mimeType}) async {
    final Directory dir = await getTemporaryDirectory();
    final File file = File('${dir.path}/${safeFileName(fileName)}');
    await file.writeAsBytes(bytes, flush: true);
    final OpenResult result = await OpenFilex.open(file.path, type: mimeType);
    if (result.type != ResultType.done) {
      throw FileOpenException(result.message);
    }
  }
}

class FileOpenException implements Exception {
  const FileOpenException(this.message);

  final String message;

  @override
  String toString() => 'FileOpenException: $message';
}

/// Ime fajla bez putanje i neobičnih znakova (naziv dolazi sa servera).
String safeFileName(String name) {
  final String base = name.split(RegExp(r'[\\/]')).last;
  final String cleaned = base.replaceAll(RegExp(r'[^A-Za-z0-9._\-]'), '_');
  return cleaned.isEmpty ? 'dokument' : cleaned;
}
