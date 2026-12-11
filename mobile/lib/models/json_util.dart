/// Tolerantno čitanje JSON polja: backend vraća decimale kao stringove, id-eve kao brojeve ili
/// stringove, a datume kao ISO-8601 ili `YYYY-MM-DD`. Nepoznato/neispravno polje je `null`, nikad izuzetak.
String? asString(Object? v) {
  if (v == null) return null;
  final String s = v.toString();
  return s.isEmpty ? null : s;
}

int? asInt(Object? v) {
  if (v is int) return v;
  if (v is num) return v.toInt();
  if (v is String) return int.tryParse(v);
  return null;
}

double? asDouble(Object? v) {
  if (v is num) return v.toDouble();
  if (v is String) return double.tryParse(v.replaceAll(',', '.'));
  return null;
}

bool asBool(Object? v) => v == true || v == 1 || v == '1' || v == 'true';

DateTime? asDate(Object? v) {
  if (v is! String || v.isEmpty) return null;
  return DateTime.tryParse(v);
}

List<Map<String, dynamic>> asMapList(Object? v) {
  if (v is! List<dynamic>) return const <Map<String, dynamic>>[];
  return v.whereType<Map<String, dynamic>>().toList();
}

/// Omotač liste: `{"data": [...]}`.
List<Map<String, dynamic>> dataList(Map<String, dynamic> json) => asMapList(json['data']);

/// Samo datum (bez vremena) u lokalnom kalendaru: 2026-12-11T23:30:00Z i 2026-12-11 su isti "dan"
/// kad se računa preostalo vrijeme do roka.
DateTime dateOnly(DateTime d) => DateTime(d.year, d.month, d.day);

/// Pun broj kalendarskih dana od `from` do `to` (negativan ako je `to` ranije).
int daysBetween(DateTime from, DateTime to) =>
    DateTime.utc(to.year, to.month, to.day).difference(DateTime.utc(from.year, from.month, from.day)).inDays;
