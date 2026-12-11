import 'package:flutter/material.dart';

/// Dizajn tokeni za Moj Veterinar mobilnu aplikaciju.
/// Bazirano na Material 3, prilagođeno veterinarskom brendu.

class VetTokens {
  // Moj Veterinar: šumsko zelena + topla pješčana, narandžasti akcent
  static const Color primary = Color(0xFF1F4D3A); // šumsko zelena
  static const Color primaryContainer = Color(0xFFD6EADF); // svijetla menta
  static const Color onPrimary = Color(0xFFFFFFFF);
  static const Color onPrimaryContainer = Color(0xFF0B1D16);

  // Sekundarne boje - toplije tone za vlasnike
  static const Color secondary = Color(0xFF6B5A3E); // topla zemlja
  static const Color secondaryContainer = Color(0xFFF3E9D7);
  static const Color onSecondary = Color(0xFFFFFFFF);
  static const Color onSecondaryContainer = Color(0xFF2A2012);

  // Ternarne - za akcente (hitna pomoć, upozorenja)
  static const Color tertiary = Color(0xFFB84E12); // Terracotta
  static const Color tertiaryContainer = Color(0xFFFFE7D1);
  static const Color onTertiary = Color(0xFFFFFFFF);
  static const Color onTertiaryContainer = Color(0xFF34140A);

  // Greyscale
  static const Color surface = Color(0xFFFBF7F0);
  static const Color surfaceVariant = Color(0xFFE0E4E7);
  static const Color onSurface = Color(0xFF191C1D);
  static const Color onSurfaceVariant = Color(0xFF444749);
  static const Color outline = Color(0xFF747779);
  static const Color outlineVariant = Color(0xFFC4C7C9);

  // Semantičke boje
  static const Color error = Color(0xFFBA1A1A);
  static const Color errorContainer = Color(0xFFFFDAD6);
  static const Color onError = Color(0xFFFFFFFF);
  static const Color onErrorContainer = Color(0xFF410002);

  static const Color success = Color(0xFF2E7D32);
  static const Color successContainer = Color(0xFFB8E5B8);
  static const Color onSuccess = Color(0xFFFFFFFF);

  static const Color warning = Color(0xFFF57F17);
  static const Color warningContainer = Color(0xFFFFE0B2);
  static const Color onWarning = Color(0xFFFFFFFF);

  // Hitna pomoć - UVIJEK crvena
  static const Color emergency = Color(0xFFD32F2F);
  static const Color emergencyContainer = Color(0xFFFFEBEE);
  static const Color onEmergency = Color(0xFFFFFFFF);

  // Vrste životinja - boje za brzo prepoznavanje
  static const Map<String, Color> speciesColors = {
    'CANINE': Color(0xFF8D6E63),     // Brown - psi
    'FELINE': Color(0xFF7B1FA2),     // Purple - mačke
    'EQUINE': Color(0xFF5D4037),     // Dark brown - konji
    'BOVINE': Color(0xFF388E3C),     // Green - goveda
    'AVIAN': Color(0xFF1976D2),      // Blue - ptice
    'REPTILE': Color(0xFF009688),    // Teal - gmazovi
    'SMALL_MAMMAL': Color(0xFFE91E63), // Pink - sitni ssaci
    'EXOTIC': Color(0xFF7B1FA2),     // Purple - ekskotične
    'WILDLIFE': Color(0xFF558B2F),   // Light green - divlje
  };

  // Status boje za termine
  static const Map<String, Color> appointmentStatusColors = {
    'requested': Color(0xFF1976D2),    // Blue
    'held': Color(0xFF1976D2),
    'confirmed': Color(0xFF388E3C),    // Green
    'checked_in': Color(0xFF009688),   // Teal
    'in_progress': Color(0xFF1976D2),  // Blue
    'completed': Color(0xFF388E3C),    // Green
    'cancelled': Color(0xFF757575),    // Grey
    'no_show': Color(0xFFD32F2F),      // Red
  };

  // Vakcinacija status
  static const Map<String, Color> vaccinationStatusColors = {
    'upcoming': Color(0xFF1976D2),
    'due_soon': Color(0xFFF57F17),
    'overdue': Color(0xFFD32F2F),
    'completed': Color(0xFF388E3C),
  };

  // Karenca: aktivna = upozorenje (narandžasto/crveno), istekla = zeleno
  static const Color withdrawalActive = Color(0xFFB84E12);
  static const Color withdrawalActiveContainer = Color(0xFFFFE7D1);

  // Zastavice laboratorijskih rezultata: N normalno, H/L van raspona, HH/LL kritično
  static const Map<String, Color> labFlagColors = {
    'N': Color(0xFF2E7D32),
    'H': Color(0xFFB84E12),
    'L': Color(0xFFB84E12),
    'HH': Color(0xFFBA1A1A),
    'LL': Color(0xFFBA1A1A),
    'A': Color(0xFFB84E12),
    'P': Color(0xFFB84E12),
  };

  // Shadow
  static const List<BoxShadow> cardShadow = [
    BoxShadow(
      color: Color(0x1A000000),
      blurRadius: 8,
      offset: Offset(0, 2),
    ),
  ];

  static const List<BoxShadow> elevatedShadow = [
    BoxShadow(
      color: Color(0x1A000000),
      blurRadius: 16,
      offset: Offset(0, 4),
    ),
  ];

  // Border radius
  static const double radiusSmall = 8.0;
  static const double radiusMedium = 16.0;
  static const double radiusLarge = 22.0;
  static const double radiusXLarge = 30.0;

  // Spacing
  static const double spaceXs = 4.0;
  static const double spaceSm = 8.0;
  static const double spaceMd = 16.0;
  static const double spaceLg = 24.0;
  static const double spaceXl = 32.0;

  // Typography
  /// Tekst: Figtree; naslovi: Quicksand (zaobljen, prijateljski). Fontovi su u assets/fonts.
  static const String fontFamily = 'Figtree';
  static const String headingFamily = 'Quicksand';

  static const TextStyle headlineLarge = TextStyle(
    fontFamily: headingFamily,
    fontSize: 32,
    fontWeight: FontWeight.w700,
    letterSpacing: -0.5,
    height: 1.2,
  );

  static const TextStyle headlineMedium = TextStyle(
    fontFamily: headingFamily,
    fontSize: 28,
    fontWeight: FontWeight.w600,
    letterSpacing: -0.25,
    height: 1.3,
  );

  static const TextStyle headlineSmall = TextStyle(
    fontFamily: headingFamily,
    fontSize: 24,
    fontWeight: FontWeight.w600,
    letterSpacing: 0,
    height: 1.3,
  );

  static const TextStyle titleLarge = TextStyle(
    fontFamily: headingFamily,
    fontSize: 22,
    fontWeight: FontWeight.w600,
    letterSpacing: 0,
    height: 1.3,
  );

  static const TextStyle titleMedium = TextStyle(
    fontFamily: headingFamily,
    fontSize: 18,
    fontWeight: FontWeight.w600,
    letterSpacing: 0.15,
    height: 1.4,
  );

  static const TextStyle titleSmall = TextStyle(
    fontFamily: headingFamily,
    fontSize: 16,
    fontWeight: FontWeight.w600,
    letterSpacing: 0.1,
    height: 1.4,
  );

  static const TextStyle bodyLarge = TextStyle(
    fontFamily: fontFamily,
    fontSize: 16,
    fontWeight: FontWeight.w400,
    letterSpacing: 0.5,
    height: 1.5,
  );

  static const TextStyle bodyMedium = TextStyle(
    fontFamily: fontFamily,
    fontSize: 14,
    fontWeight: FontWeight.w400,
    letterSpacing: 0.25,
    height: 1.5,
  );

  static const TextStyle bodySmall = TextStyle(
    fontFamily: fontFamily,
    fontSize: 12,
    fontWeight: FontWeight.w400,
    letterSpacing: 0.4,
    height: 1.4,
  );

  static const TextStyle labelLarge = TextStyle(
    fontFamily: fontFamily,
    fontSize: 14,
    fontWeight: FontWeight.w500,
    letterSpacing: 0.1,
    height: 1.4,
  );

  static const TextStyle labelMedium = TextStyle(
    fontFamily: fontFamily,
    fontSize: 12,
    fontWeight: FontWeight.w500,
    letterSpacing: 0.5,
    height: 1.4,
  );

  static const TextStyle labelSmall = TextStyle(
    fontFamily: fontFamily,
    fontSize: 11,
    fontWeight: FontWeight.w500,
    letterSpacing: 0.5,
    height: 1.4,
  );
}