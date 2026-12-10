import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:veterinarian_saas_mobile/locale_resolution.dart';

/// Serbian Latin / Bosnian is the default; Cyrillic only when the device explicitly asks for it,
/// and English is never the fallback (same rule as SetUiLocale on the platform).
void main() {
  const List<Locale> supported = <Locale>[Locale('bs'), Locale('sr'), Locale('hr'), Locale('en')];

  test('no device locale falls back to Bosnian, not English', () {
    expect(resolveAppLocale(null, supported), const Locale('bs'));
  });

  test('an unsupported device language falls back to Bosnian', () {
    expect(resolveAppLocale(const Locale('fr'), supported), const Locale('bs'));
  });

  test('a supported device language is used', () {
    expect(resolveAppLocale(const Locale('sr'), supported), const Locale('sr'));
    expect(resolveAppLocale(const Locale('hr', 'HR'), supported), const Locale('hr'));
  });
}
