import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

class AppColors {
  static const Color orange = Color(0xFFFF7017);
  static const Color orangeLight = Color(0xFFFFAB7C);
  static const Color orangeSoft = Color(0xFFFFDBC4);
  static const Color orangeVeryLight = Color(0xFFFFE2D2);
  static const Color orangeMuted = Color(0xFFFFF3EB);

  // User (non-reseller) brand — web platform #5156BE / #A2A1FF
  static const Color indigo = Color(0xFF5156BE);
  static const Color indigoLight = Color(0xFFA2A1FF);
  static const Color indigoSoft = Color(0xFFC1C0FF);
  static const Color indigoMuted = Color(0xFFEDEEF8);

  static const Color darkBtn = Color(0xFF151720);
  static const Color bg = Color(0xFFF7F7FA);
  static const Color card = Color(0xFFFFFFFF);
  static const Color mutedCard = Color(0xFFFFFBFA);
  static const Color border = Color(0xFFE9E9EF);
  static const Color text = Color(0xFF18181B);
  static const Color subtext = Color(0xFF7D7D8C);
  static const Color success = Color(0xFF2BB47D);
  static const Color successBg = Color(0xFFDCF8EB);
  static const Color error = Color(0xFFC74444);
  static const Color errorBg = Color(0xFFFFE5E5);
  static const Color warning = Color(0xFFC85D13);
  static const Color warningBg = Color(0xFFFFE7D6);
}

class AppTheme {
  static ThemeData get light => ThemeData(
        useMaterial3: true,
        colorScheme: ColorScheme.fromSeed(
          seedColor: AppColors.orange,
          primary: AppColors.orange,
          surface: AppColors.bg,
        ),
        scaffoldBackgroundColor: AppColors.bg,
        textTheme: GoogleFonts.interTextTheme().copyWith(
          headlineLarge: GoogleFonts.inter(
            fontSize: 32,
            fontWeight: FontWeight.w800,
            color: AppColors.text,
          ),
          headlineMedium: GoogleFonts.inter(
            fontSize: 24,
            fontWeight: FontWeight.w800,
            color: AppColors.text,
          ),
          titleLarge: GoogleFonts.inter(
            fontSize: 18,
            fontWeight: FontWeight.w700,
            color: AppColors.text,
          ),
          titleMedium: GoogleFonts.inter(
            fontSize: 15,
            fontWeight: FontWeight.w600,
            color: AppColors.text,
          ),
          bodyMedium: GoogleFonts.inter(
            fontSize: 14,
            color: AppColors.subtext,
          ),
          bodySmall: GoogleFonts.inter(
            fontSize: 12,
            color: AppColors.subtext,
          ),
        ),
        appBarTheme: AppBarTheme(
          backgroundColor: AppColors.card,
          elevation: 0,
          scrolledUnderElevation: 1,
          shadowColor: AppColors.border,
          iconTheme: const IconThemeData(color: AppColors.text),
          titleTextStyle: GoogleFonts.inter(
            fontSize: 17,
            fontWeight: FontWeight.w700,
            color: AppColors.text,
          ),
        ),
        navigationBarTheme: NavigationBarThemeData(
          backgroundColor: AppColors.card,
          indicatorColor: AppColors.orangeMuted,
          labelTextStyle: WidgetStateProperty.resolveWith((states) {
            if (states.contains(WidgetState.selected)) {
              return GoogleFonts.inter(
                fontSize: 11,
                fontWeight: FontWeight.w700,
                color: AppColors.orange,
              );
            }
            return GoogleFonts.inter(
              fontSize: 11,
              fontWeight: FontWeight.w500,
              color: AppColors.subtext,
            );
          }),
          iconTheme: WidgetStateProperty.resolveWith((states) {
            if (states.contains(WidgetState.selected)) {
              return const IconThemeData(color: AppColors.orange, size: 22);
            }
            return const IconThemeData(color: AppColors.subtext, size: 22);
          }),
        ),
        cardTheme: CardThemeData(
          color: AppColors.card,
          elevation: 0,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(18),
            side: const BorderSide(color: AppColors.border),
          ),
        ),
        inputDecorationTheme: InputDecorationTheme(
          filled: true,
          fillColor: AppColors.card,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: AppColors.border),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: AppColors.border),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(14),
            borderSide: const BorderSide(color: AppColors.orange, width: 1.5),
          ),
          labelStyle: GoogleFonts.inter(color: AppColors.subtext, fontSize: 14),
          hintStyle: GoogleFonts.inter(color: AppColors.subtext, fontSize: 14),
          contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
        ),
        elevatedButtonTheme: ElevatedButtonThemeData(
          style: ElevatedButton.styleFrom(
            backgroundColor: AppColors.orange,
            foregroundColor: Colors.white,
            elevation: 0,
            padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 14),
            shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
            textStyle: GoogleFonts.inter(fontSize: 15, fontWeight: FontWeight.w700),
          ),
        ),
        chipTheme: ChipThemeData(
          backgroundColor: AppColors.bg,
          selectedColor: AppColors.orangeMuted,
          side: const BorderSide(color: AppColors.border),
          labelStyle: GoogleFonts.inter(fontSize: 12, fontWeight: FontWeight.w600),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
        ),
        dividerTheme: const DividerThemeData(
          color: AppColors.border,
          thickness: 1,
          space: 1,
        ),
      );
}
