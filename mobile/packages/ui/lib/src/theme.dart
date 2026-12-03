import 'package:flutter/material.dart';

import 'digits.dart';
import 'tokens.g.dart';

const _arabicFamily = 'packages/tolbazar_ui/${TbType.arabicScriptFamily}';
const _afghaniSign = 'packages/tolbazar_ui/TbAfghaniSign';

/// Material theme built from the design tokens. Arabic-script locales (ps, fa) use
/// Vazirmatn with line-height 1.7 (CLAUDE.md); English uses the platform font at 1.5.
/// Every style falls back to a one-glyph font for ؋, which Vazirmatn lacks.
abstract final class TbTheme {
  static ThemeData light(Locale locale) {
    final arabic = isArabicScript(locale);
    final scheme = const ColorScheme(
      brightness: Brightness.light,
      // Filled buttons and active states use primary-dark: white on it passes WCAG AA.
      primary: TbColors.primaryDark,
      onPrimary: TbColors.onPrimary,
      primaryContainer: TbColors.primarySoft,
      onPrimaryContainer: TbColors.text,
      secondary: TbColors.primary,
      onSecondary: TbColors.onPrimary,
      error: TbColors.danger,
      onError: TbColors.onPrimary,
      surface: TbColors.surface,
      onSurface: TbColors.text,
      onSurfaceVariant: TbColors.textMutedStrong,
      outline: TbColors.border,
      outlineVariant: TbColors.border,
      surfaceContainerLowest: TbColors.surface,
      surfaceContainerLow: TbColors.background,
      surfaceContainer: TbColors.background,
      surfaceContainerHigh: TbColors.background,
      surfaceContainerHighest: TbColors.border,
    );
    final text = _textTheme(arabic);
    final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(TbRadius.md));
    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: TbColors.background,
      fontFamily: arabic ? _arabicFamily : null,
      fontFamilyFallback: const [_afghaniSign],
      textTheme: text,
      primaryTextTheme: text,
      materialTapTargetSize: MaterialTapTargetSize.padded,
      appBarTheme: AppBarTheme(
        backgroundColor: TbColors.surface,
        foregroundColor: TbColors.text,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        scrolledUnderElevation: 1,
        toolbarHeight: TbSize.headerHeight,
        titleTextStyle: text.titleMedium,
      ),
      cardTheme: CardThemeData(
        color: TbColors.surface,
        surfaceTintColor: Colors.transparent,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(TbRadius.md),
          side: const BorderSide(color: TbColors.border),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          minimumSize: const Size(TbSize.touchMin, TbSize.touchMin),
          shape: shape,
          textStyle: text.labelLarge,
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          minimumSize: const Size(TbSize.touchMin, TbSize.touchMin),
          shape: shape,
          foregroundColor: TbColors.primaryDark,
          side: const BorderSide(color: TbColors.border),
          textStyle: text.labelLarge,
        ),
      ),
      textButtonTheme: TextButtonThemeData(
        style: TextButton.styleFrom(
          minimumSize: const Size(TbSize.touchMin, TbSize.touchMin),
          foregroundColor: TbColors.primaryDark,
          textStyle: text.labelLarge,
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: TbColors.surface,
        contentPadding: const EdgeInsetsDirectional.symmetric(horizontal: TbSpace.s4, vertical: TbSpace.s3),
        border: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TbRadius.md),
          borderSide: const BorderSide(color: TbColors.border),
        ),
        enabledBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TbRadius.md),
          borderSide: const BorderSide(color: TbColors.border),
        ),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(TbRadius.md),
          borderSide: const BorderSide(color: TbColors.primaryDark, width: 2),
        ),
        hintStyle: text.bodyMedium?.copyWith(color: TbColors.textMutedStrong),
      ),
      navigationBarTheme: NavigationBarThemeData(
        height: TbSize.bottomNavHeight,
        backgroundColor: TbColors.surface,
        surfaceTintColor: Colors.transparent,
        indicatorColor: TbColors.primarySoft,
        labelTextStyle: WidgetStateProperty.resolveWith(
          (s) => text.labelSmall?.copyWith(
            color: s.contains(WidgetState.selected) ? TbColors.primaryDark : TbColors.textMutedStrong,
          ),
        ),
        iconTheme: WidgetStateProperty.resolveWith(
          (s) => IconThemeData(color: s.contains(WidgetState.selected) ? TbColors.primaryDark : TbColors.textMutedStrong),
        ),
      ),
      chipTheme: ChipThemeData(
        backgroundColor: TbColors.primarySoft,
        labelStyle: text.labelMedium?.copyWith(color: TbColors.text),
        side: BorderSide.none,
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(TbRadius.pill)),
      ),
      dividerTheme: const DividerThemeData(color: TbColors.border, space: 1),
      snackBarTheme: SnackBarThemeData(
        behavior: SnackBarBehavior.floating,
        backgroundColor: TbColors.text,
        contentTextStyle: text.bodyMedium?.copyWith(color: TbColors.onPrimary),
      ),
    );
  }

  static TextTheme _textTheme(bool arabic) {
    final height = arabic ? TbType.lineHeightArabicScript : TbType.lineHeightLatin;
    TextStyle s(double size, FontWeight weight) => TextStyle(
          fontSize: size,
          fontWeight: weight,
          height: height,
          color: TbColors.text,
          fontFamily: arabic ? _arabicFamily : null,
          fontFamilyFallback: const [_afghaniSign],
        );
    return TextTheme(
      displaySmall: s(TbFontSize.s3xl, TbType.bold),
      headlineMedium: s(TbFontSize.s2xl, TbType.bold),
      headlineSmall: s(TbFontSize.xl, TbType.bold),
      titleLarge: s(TbFontSize.xl, TbType.bold),
      titleMedium: s(TbFontSize.lg, TbType.bold),
      titleSmall: s(TbFontSize.md, TbType.bold),
      bodyLarge: s(TbFontSize.md, TbType.regular),
      bodyMedium: s(TbFontSize.sm, TbType.regular),
      bodySmall: s(TbFontSize.xs, TbType.regular),
      labelLarge: s(TbFontSize.md, TbType.bold),
      labelMedium: s(TbFontSize.sm, TbType.medium),
      labelSmall: s(TbFontSize.xs, TbType.medium),
    );
  }
}
