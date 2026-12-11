import 'package:intl/intl.dart';

final DateFormat _dateFmt = DateFormat('dd.MM.yyyy');
final DateFormat _dateTimeFmt = DateFormat('dd.MM.yyyy HH:mm');

/// `11.12.2026` (lokalno vrijeme uređaja); `—` kad datuma nema.
String fmtDate(DateTime? d) => d == null ? '—' : _dateFmt.format(d.toLocal());

String fmtDateTime(DateTime? d) => d == null ? '—' : _dateTimeFmt.format(d.toLocal());

/// Težina bez suvišnih nula: 12.5 -> "12.5", 12.0 -> "12".
String fmtKg(double kg) => kg == kg.roundToDouble() ? kg.toStringAsFixed(0) : kg.toStringAsFixed(1);
