import 'json_util.dart';

/// Red rezultata `{name,value,unit,ref_low,ref_high,flag}`; zastavice: N, H, L, HH, LL, A, P.
class LabResultRow {
  const LabResultRow({required this.name, this.value, this.unit, this.refLow, this.refHigh, this.flag});

  final String name;
  final String? value;
  final String? unit;
  final String? refLow;
  final String? refHigh;
  final String? flag;

  factory LabResultRow.fromJson(Map<String, dynamic> json) => LabResultRow(
        name: asString(json['name']) ?? '',
        value: asString(json['value']),
        unit: asString(json['unit']),
        refLow: asString(json['ref_low']),
        refHigh: asString(json['ref_high']),
        flag: asString(json['flag'])?.toUpperCase(),
      );

  static const Set<String> abnormalFlags = <String>{'H', 'L', 'HH', 'LL', 'A', 'P'};

  bool get isAbnormal => abnormalFlags.contains(flag);
  bool get isCritical => flag == 'HH' || flag == 'LL';

  /// Referentni raspon za prikaz: "0 – 400", "≥ 0", "≤ 400" ili `null` kad nije zadan.
  String? get referenceRange {
    final bool lo = refLow != null;
    final bool hi = refHigh != null;
    if (lo && hi) return '$refLow – $refHigh';
    if (lo) return '≥ $refLow';
    if (hi) return '≤ $refHigh';
    return null;
  }
}

/// Status uzorka: `received`, `in_progress`, `sent_to_lab`, `completed`, `cancelled`.
class LabSample {
  const LabSample({
    required this.id,
    this.sampleCode,
    this.sampleType,
    this.subject,
    this.collectedAt,
    this.collectedBy,
    this.testsRequested = const <String>[],
    required this.status,
    this.externalLabName,
    this.sentToLabAt,
    this.reportedAt,
    this.hasPdf = false,
    this.hasAbnormalResults = false,
    this.results = const <LabResultRow>[],
    this.veterinarianNote,
    this.documentId,
    this.disclaimer,
  });

  final String id;
  final String? sampleCode;
  final String? sampleType;
  final String? subject;
  final DateTime? collectedAt;
  final String? collectedBy;
  final List<String> testsRequested;
  final String status;
  final String? externalLabName;
  final DateTime? sentToLabAt;
  final DateTime? reportedAt;
  final bool hasPdf;
  final bool hasAbnormalResults;
  final List<LabResultRow> results;
  final String? veterinarianNote;
  final String? documentId;
  final String? disclaimer;

  factory LabSample.fromJson(Map<String, dynamic> json) {
    final Object? tests = json['tests_requested'];
    return LabSample(
      id: asString(json['id']) ?? '',
      sampleCode: asString(json['sample_code']),
      sampleType: asString(json['sample_type']),
      subject: asString(json['subject']),
      collectedAt: asDate(json['collected_at']),
      collectedBy: asString(json['collected_by']),
      testsRequested:
          tests is List<dynamic> ? tests.map((Object? e) => asString(e)).whereType<String>().toList() : const <String>[],
      status: asString(json['status']) ?? 'received',
      externalLabName: asString(json['external_lab_name']),
      sentToLabAt: asDate(json['sent_to_lab_at']),
      reportedAt: asDate(json['reported_at']),
      hasPdf: asBool(json['has_pdf']),
      hasAbnormalResults: asBool(json['has_abnormal_results']),
      results: asMapList(json['results']).map(LabResultRow.fromJson).toList(),
      veterinarianNote: asString(json['veterinarian_note']),
      documentId: asString(json['document_id']),
      disclaimer: asString(json['disclaimer']),
    );
  }

  bool get isCompleted => status == 'completed';
}
