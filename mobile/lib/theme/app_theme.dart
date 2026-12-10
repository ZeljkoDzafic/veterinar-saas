import 'package:flutter/material.dart';
import 'vet_tokens.dart';

/// Tema za Moj Veterinar mobilnu aplikaciju.
/// Svijetla i tamna tema prate sistemsku postavku.

class AppTheme {
  static ThemeData light() {
    const ColorScheme colorScheme = ColorScheme.light(
      primary: VetTokens.primary,
      primaryContainer: VetTokens.primaryContainer,
      onPrimary: VetTokens.onPrimary,
      onPrimaryContainer: VetTokens.onPrimaryContainer,
      secondary: VetTokens.secondary,
      secondaryContainer: VetTokens.secondaryContainer,
      onSecondary: VetTokens.onSecondary,
      onSecondaryContainer: VetTokens.onSecondaryContainer,
      tertiary: VetTokens.tertiary,
      tertiaryContainer: VetTokens.tertiaryContainer,
      onTertiary: VetTokens.onTertiary,
      onTertiaryContainer: VetTokens.onTertiaryContainer,
      surface: VetTokens.surface,
      surfaceContainerHighest: VetTokens.surfaceVariant,
      onSurface: VetTokens.onSurface,
      onSurfaceVariant: VetTokens.onSurfaceVariant,
      outline: VetTokens.outline,
      outlineVariant: VetTokens.outlineVariant,
      error: VetTokens.error,
      errorContainer: VetTokens.errorContainer,
      onError: VetTokens.onError,
      onErrorContainer: VetTokens.onErrorContainer,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      fontFamily: VetTokens.fontFamily,
      brightness: Brightness.light,

      // AppBar
      appBarTheme: AppBarTheme(
        backgroundColor: colorScheme.surface,
        foregroundColor: colorScheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 1,
        surfaceTintColor: colorScheme.primaryContainer,
        centerTitle: false,
        titleTextStyle: VetTokens.titleLarge.copyWith(color: colorScheme.onSurface),
      ),

      // NavigationBar
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: colorScheme.surface,
        indicatorColor: colorScheme.primaryContainer,
        labelTextStyle: WidgetStateProperty.resolveWith<TextStyle>((states) {
          if (states.contains(WidgetState.selected)) {
            return VetTokens.labelLarge.copyWith(color: colorScheme.primary);
          }
          return VetTokens.labelMedium.copyWith(color: colorScheme.onSurfaceVariant);
        }),
        iconTheme: WidgetStateProperty.resolveWith<IconThemeData>((states) {
          if (states.contains(WidgetState.selected)) {
            return IconThemeData(color: colorScheme.primary, size: 24);
          }
          return IconThemeData(color: colorScheme.onSurfaceVariant, size: 24);
        }),
        height: 72,
      ),

      // Card
      cardTheme: CardThemeData(
        color: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.5),
        shadowColor: colorScheme.shadow,
        elevation: 1,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          side: BorderSide(color: colorScheme.outlineVariant, width: 1),
        ),
        margin: const EdgeInsets.all(VetTokens.spaceSm),
      ),

      // ElevatedButton
      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: colorScheme.primary,
          foregroundColor: colorScheme.onPrimary,
          elevation: 0,
          shadowColor: colorScheme.shadow,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          ),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      // FilledButton
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: colorScheme.primary,
          foregroundColor: colorScheme.onPrimary,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          ),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      // OutlinedButton
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: colorScheme.primary,
          side: BorderSide(color: colorScheme.primary, width: 1.5),
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          ),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      // TextButton
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: colorScheme.primary,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceMd,
            vertical: VetTokens.spaceSm,
          ),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(VetTokens.radiusSmall),
          ),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      // InputDecoration
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: VetTokens.spaceMd,
          vertical: VetTokens.spaceMd,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.outlineVariant),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.outlineVariant),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.primary, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.error),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.error, width: 2),
        ),
        labelStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        hintStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant.withValues(alpha: 0.6)),
        errorStyle: VetTokens.bodySmall.copyWith(color: colorScheme.error),
        floatingLabelStyle: VetTokens.bodySmall.copyWith(color: colorScheme.primary),
      ),

      // Chip
      chipTheme: ChipThemeData(
        backgroundColor: colorScheme.surfaceContainerHighest,
        selectedColor: colorScheme.primaryContainer,
        disabledColor: colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
        labelStyle: VetTokens.labelMedium.copyWith(color: colorScheme.onSurface),
        secondaryLabelStyle: VetTokens.labelMedium.copyWith(color: colorScheme.onPrimaryContainer),
        padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceSm, vertical: VetTokens.spaceXs),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
        side: BorderSide(color: colorScheme.outlineVariant),
      ),

      // Divider
      dividerTheme: DividerThemeData(
        color: colorScheme.outlineVariant,
        thickness: 1,
        space: VetTokens.spaceMd,
      ),

      // ListTile
      listTileTheme: ListTileThemeData(
        contentPadding: const EdgeInsets.symmetric(
          horizontal: VetTokens.spaceMd,
          vertical: VetTokens.spaceXs,
        ),
        titleTextStyle: VetTokens.titleMedium.copyWith(color: colorScheme.onSurface),
        subtitleTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        leadingAndTrailingTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        iconColor: colorScheme.onSurfaceVariant,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
      ),

      // Dialog
      dialogTheme: DialogThemeData(
        backgroundColor: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.5),
        elevation: 8,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
        titleTextStyle: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        contentTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurface),
      ),

      // BottomSheet
      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.5),
        elevation: 8,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(VetTokens.radiusXLarge)),
        ),
        modalBackgroundColor: colorScheme.surface,
      ),

      // SnackBar
      snackBarTheme: SnackBarThemeData(
        backgroundColor: colorScheme.inverseSurface,
        contentTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onInverseSurface),
        actionTextColor: colorScheme.primaryContainer,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
        elevation: 4,
      ),

      // FloatingActionButton
      floatingActionButtonTheme: FloatingActionButtonThemeData(
        backgroundColor: colorScheme.primary,
        foregroundColor: colorScheme.onPrimary,
        elevation: 4,
        focusElevation: 6,
        hoverElevation: 8,
        highlightElevation: 10,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
      ),

      // SegmentedButton
      segmentedButtonTheme: SegmentedButtonThemeData(
        style: ButtonStyle(
          backgroundColor: WidgetStateProperty.resolveWith<Color>((states) {
            if (states.contains(WidgetState.selected)) {
              return colorScheme.primaryContainer;
            }
            return colorScheme.surfaceContainerHighest;
          }),
          foregroundColor: WidgetStateProperty.resolveWith<Color>((states) {
            if (states.contains(WidgetState.selected)) {
              return colorScheme.onPrimaryContainer;
            }
            return colorScheme.onSurfaceVariant;
          }),
          padding: WidgetStateProperty.all(const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceMd,
            vertical: VetTokens.spaceSm,
          )),
          shape: WidgetStateProperty.all(
            RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
          ),
          side: WidgetStateProperty.resolveWith<BorderSide>((states) {
            if (states.contains(WidgetState.selected)) {
              return BorderSide(color: colorScheme.primary, width: 2);
            }
            return BorderSide(color: colorScheme.outlineVariant);
          }),
        ),
      ),

      // TextTheme
      textTheme: TextTheme(
        displayLarge: VetTokens.headlineLarge.copyWith(color: colorScheme.onSurface),
        displayMedium: VetTokens.headlineMedium.copyWith(color: colorScheme.onSurface),
        displaySmall: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        headlineLarge: VetTokens.headlineLarge.copyWith(color: colorScheme.onSurface),
        headlineMedium: VetTokens.headlineMedium.copyWith(color: colorScheme.onSurface),
        headlineSmall: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        titleLarge: VetTokens.titleLarge.copyWith(color: colorScheme.onSurface),
        titleMedium: VetTokens.titleMedium.copyWith(color: colorScheme.onSurface),
        titleSmall: VetTokens.titleSmall.copyWith(color: colorScheme.onSurface),
        bodyLarge: VetTokens.bodyLarge.copyWith(color: colorScheme.onSurface),
        bodyMedium: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurface),
        bodySmall: VetTokens.bodySmall.copyWith(color: colorScheme.onSurfaceVariant),
        labelLarge: VetTokens.labelLarge.copyWith(color: colorScheme.onSurface),
        labelMedium: VetTokens.labelMedium.copyWith(color: colorScheme.onSurface),
        labelSmall: VetTokens.labelSmall.copyWith(color: colorScheme.onSurfaceVariant),
      ),
    );
  }

  static ThemeData dark() {
    const ColorScheme colorScheme = ColorScheme.dark(
      primary: VetTokens.primaryContainer,
      primaryContainer: VetTokens.primary,
      onPrimary: VetTokens.onPrimaryContainer,
      onPrimaryContainer: VetTokens.onPrimary,
      secondary: VetTokens.secondaryContainer,
      secondaryContainer: VetTokens.secondary,
      onSecondary: VetTokens.onSecondaryContainer,
      onSecondaryContainer: VetTokens.onSecondary,
      tertiary: VetTokens.tertiaryContainer,
      tertiaryContainer: VetTokens.tertiary,
      onTertiary: VetTokens.onTertiaryContainer,
      onTertiaryContainer: VetTokens.onTertiary,
      surface: Color(0xFF121212),
      surfaceContainerHighest: Color(0xFF1E1E1E),
      onSurface: Color(0xFFE6E6E6),
      onSurfaceVariant: Color(0xFFB0B0B0),
      outline: Color(0xFF8A8A8A),
      outlineVariant: Color(0xFF444444),
      error: Color(0xFFFFB4AB),
      errorContainer: Color(0xFF93000A),
      onError: Color(0xFF690005),
      onErrorContainer: Color(0xFFFFDAD6),
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: colorScheme,
      fontFamily: VetTokens.fontFamily,
      brightness: Brightness.dark,

      appBarTheme: AppBarTheme(
        backgroundColor: colorScheme.surface,
        foregroundColor: colorScheme.onSurface,
        elevation: 0,
        scrolledUnderElevation: 1,
        surfaceTintColor: colorScheme.primaryContainer,
        centerTitle: false,
        titleTextStyle: VetTokens.titleLarge.copyWith(color: colorScheme.onSurface),
      ),

      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: colorScheme.surface,
        indicatorColor: colorScheme.primaryContainer,
        labelTextStyle: WidgetStateProperty.resolveWith<TextStyle>((states) {
          if (states.contains(WidgetState.selected)) {
            return VetTokens.labelLarge.copyWith(color: colorScheme.primary);
          }
          return VetTokens.labelMedium.copyWith(color: colorScheme.onSurfaceVariant);
        }),
        iconTheme: WidgetStateProperty.resolveWith<IconThemeData>((states) {
          if (states.contains(WidgetState.selected)) {
            return IconThemeData(color: colorScheme.primary, size: 24);
          }
          return IconThemeData(color: colorScheme.onSurfaceVariant, size: 24);
        }),
        height: 72,
      ),

      cardTheme: CardThemeData(
        color: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.3),
        shadowColor: colorScheme.shadow,
        elevation: 1,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          side: BorderSide(color: colorScheme.outlineVariant, width: 1),
        ),
        margin: const EdgeInsets.all(VetTokens.spaceSm),
      ),

      elevatedButtonTheme: ElevatedButtonThemeData(
        style: ElevatedButton.styleFrom(
          backgroundColor: colorScheme.primary,
          foregroundColor: colorScheme.onPrimary,
          elevation: 0,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: colorScheme.primary,
          foregroundColor: colorScheme.onPrimary,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: colorScheme.primary,
          side: BorderSide(color: colorScheme.primary, width: 1.5),
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceLg,
            vertical: VetTokens.spaceMd,
          ),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          foregroundColor: colorScheme.primary,
          padding: const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceMd,
            vertical: VetTokens.spaceSm,
          ),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusSmall)),
          textStyle: VetTokens.labelLarge,
        ),
      ),

      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
        contentPadding: const EdgeInsets.symmetric(
          horizontal: VetTokens.spaceMd,
          vertical: VetTokens.spaceMd,
        ),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.outlineVariant),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.outlineVariant),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.primary, width: 2),
        ),
        errorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.error),
        ),
        focusedErrorBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(VetTokens.radiusMedium),
          borderSide: BorderSide(color: colorScheme.error, width: 2),
        ),
        labelStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        hintStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant.withValues(alpha: 0.6)),
        errorStyle: VetTokens.bodySmall.copyWith(color: colorScheme.error),
        floatingLabelStyle: VetTokens.bodySmall.copyWith(color: colorScheme.primary),
      ),

      chipTheme: ChipThemeData(
        backgroundColor: colorScheme.surfaceContainerHighest,
        selectedColor: colorScheme.primaryContainer,
        disabledColor: colorScheme.surfaceContainerHighest.withValues(alpha: 0.5),
        labelStyle: VetTokens.labelMedium.copyWith(color: colorScheme.onSurface),
        secondaryLabelStyle: VetTokens.labelMedium.copyWith(color: colorScheme.onPrimaryContainer),
        padding: const EdgeInsets.symmetric(horizontal: VetTokens.spaceSm, vertical: VetTokens.spaceXs),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
        side: BorderSide(color: colorScheme.outlineVariant),
      ),

      dividerTheme: DividerThemeData(
        color: colorScheme.outlineVariant,
        thickness: 1,
        space: VetTokens.spaceMd,
      ),

      listTileTheme: ListTileThemeData(
        contentPadding: const EdgeInsets.symmetric(
          horizontal: VetTokens.spaceMd,
          vertical: VetTokens.spaceXs,
        ),
        titleTextStyle: VetTokens.titleMedium.copyWith(color: colorScheme.onSurface),
        subtitleTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        leadingAndTrailingTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurfaceVariant),
        iconColor: colorScheme.onSurfaceVariant,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
      ),

      dialogTheme: DialogThemeData(
        backgroundColor: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.3),
        elevation: 8,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
        titleTextStyle: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        contentTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurface),
      ),

      bottomSheetTheme: BottomSheetThemeData(
        backgroundColor: colorScheme.surface,
        surfaceTintColor: colorScheme.primaryContainer.withValues(alpha: 0.3),
        elevation: 8,
        shape: const RoundedRectangleBorder(
          borderRadius: BorderRadius.vertical(top: Radius.circular(VetTokens.radiusXLarge)),
        ),
        modalBackgroundColor: colorScheme.surface,
      ),

      snackBarTheme: SnackBarThemeData(
        backgroundColor: colorScheme.inverseSurface,
        contentTextStyle: VetTokens.bodyMedium.copyWith(color: colorScheme.onInverseSurface),
        actionTextColor: colorScheme.primaryContainer,
        behavior: SnackBarBehavior.floating,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
        elevation: 4,
      ),

      floatingActionButtonTheme: FloatingActionButtonThemeData(
        backgroundColor: colorScheme.primary,
        foregroundColor: colorScheme.onPrimary,
        elevation: 4,
        focusElevation: 6,
        hoverElevation: 8,
        highlightElevation: 10,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusLarge)),
      ),

      segmentedButtonTheme: SegmentedButtonThemeData(
        style: ButtonStyle(
          backgroundColor: WidgetStateProperty.resolveWith<Color>((states) {
            if (states.contains(WidgetState.selected)) {
              return colorScheme.primaryContainer;
            }
            return colorScheme.surfaceContainerHighest;
          }),
          foregroundColor: WidgetStateProperty.resolveWith<Color>((states) {
            if (states.contains(WidgetState.selected)) {
              return colorScheme.onPrimaryContainer;
            }
            return colorScheme.onSurfaceVariant;
          }),
          padding: WidgetStateProperty.all(const EdgeInsets.symmetric(
            horizontal: VetTokens.spaceMd,
            vertical: VetTokens.spaceSm,
          )),
          shape: WidgetStateProperty.all(
            RoundedRectangleBorder(borderRadius: BorderRadius.circular(VetTokens.radiusMedium)),
          ),
          side: WidgetStateProperty.resolveWith<BorderSide>((states) {
            if (states.contains(WidgetState.selected)) {
              return BorderSide(color: colorScheme.primary, width: 2);
            }
            return BorderSide(color: colorScheme.outlineVariant);
          }),
        ),
      ),

      textTheme: TextTheme(
        displayLarge: VetTokens.headlineLarge.copyWith(color: colorScheme.onSurface),
        displayMedium: VetTokens.headlineMedium.copyWith(color: colorScheme.onSurface),
        displaySmall: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        headlineLarge: VetTokens.headlineLarge.copyWith(color: colorScheme.onSurface),
        headlineMedium: VetTokens.headlineMedium.copyWith(color: colorScheme.onSurface),
        headlineSmall: VetTokens.headlineSmall.copyWith(color: colorScheme.onSurface),
        titleLarge: VetTokens.titleLarge.copyWith(color: colorScheme.onSurface),
        titleMedium: VetTokens.titleMedium.copyWith(color: colorScheme.onSurface),
        titleSmall: VetTokens.titleSmall.copyWith(color: colorScheme.onSurface),
        bodyLarge: VetTokens.bodyLarge.copyWith(color: colorScheme.onSurface),
        bodyMedium: VetTokens.bodyMedium.copyWith(color: colorScheme.onSurface),
        bodySmall: VetTokens.bodySmall.copyWith(color: colorScheme.onSurfaceVariant),
        labelLarge: VetTokens.labelLarge.copyWith(color: colorScheme.onSurface),
        labelMedium: VetTokens.labelMedium.copyWith(color: colorScheme.onSurface),
        labelSmall: VetTokens.labelSmall.copyWith(color: colorScheme.onSurfaceVariant),
      ),
    );
  }
}