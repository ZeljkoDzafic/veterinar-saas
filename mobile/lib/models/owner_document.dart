import 'json_util.dart';

/// Dokument vidljiv vlasniku (`GET /portal/documents`).
class OwnerDocument {
  const OwnerDocument({required this.id, this.type, this.name, this.mimeType, this.size, this.createdAt});

  final String id;
  final String? type;
  final String? name;
  final String? mimeType;
  final int? size;
  final DateTime? createdAt;

  factory OwnerDocument.fromJson(Map<String, dynamic> json) => OwnerDocument(
        id: asString(json['id']) ?? '',
        type: asString(json['type']),
        name: asString(json['name']),
        mimeType: asString(json['mime_type']),
        size: asInt(json['size']),
        createdAt: asDate(json['created_at']),
      );

  bool get isPdf => (mimeType ?? '').toLowerCase().contains('pdf') || (name ?? '').toLowerCase().endsWith('.pdf');
}
