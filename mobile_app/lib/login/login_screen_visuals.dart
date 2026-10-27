import 'dart:math' as math;
import 'dart:ui';

import 'package:flutter/material.dart';
import 'package:flutterapp/theme/app_theme.dart';
import 'package:google_fonts/google_fonts.dart';

/// Atmospheric hero + background for the login screen (no logo white card).
class LoginAtmosphereBackground extends StatelessWidget {
  const LoginAtmosphereBackground({super.key});

  @override
  Widget build(BuildContext context) {
    return Stack(
      fit: StackFit.expand,
      children: [
        const DecoratedBox(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Color(0xFF0A2E5C),
                Color(0xFF0D47A1),
                Color(0xFF1565C0),
                Color(0xFF1E88E5),
              ],
              stops: [0.0, 0.38, 0.72, 1.0],
            ),
          ),
        ),
        CustomPaint(painter: _LoginOrbPainter()),
        DecoratedBox(
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topCenter,
              end: Alignment.bottomCenter,
              colors: [
                Colors.transparent,
                Colors.white.withValues(alpha: 0.04),
                Colors.white.withValues(alpha: 0.18),
              ],
              stops: const [0.45, 0.78, 1.0],
            ),
          ),
        ),
      ],
    );
  }
}

class _LoginOrbPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final w = size.width;
    final h = size.height;

    void orb(Offset center, double radius, Color color) {
      final paint = Paint()
        ..shader = RadialGradient(
          colors: [
            color.withValues(alpha: 0.22),
            color.withValues(alpha: 0.06),
            Colors.transparent,
          ],
          stops: const [0.0, 0.55, 1.0],
        ).createShader(Rect.fromCircle(center: center, radius: radius));
      canvas.drawCircle(center, radius, paint);
    }

    orb(Offset(w * 0.88, h * 0.08), w * 0.42, const Color(0xFF7CB342));
    orb(Offset(w * 0.06, h * 0.22), w * 0.34, const Color(0xFF4FC3F7));
    orb(Offset(w * 0.72, h * 0.38), w * 0.28, Colors.white);

    final ringPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.2
      ..color = Colors.white.withValues(alpha: 0.08);
    canvas.drawCircle(Offset(w * 0.18, h * 0.34), w * 0.22, ringPaint);
    canvas.drawCircle(Offset(w * 0.18, h * 0.34), w * 0.30, ringPaint);

    final arcPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5
      ..color = const Color(0xFF7CB342).withValues(alpha: 0.14);
    final arcRect = Rect.fromCircle(
      center: Offset(w * 0.92, h * 0.28),
      radius: w * 0.18,
    );
    canvas.drawArc(arcRect, math.pi * 0.15, math.pi * 0.9, false, arcPaint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

class LoginHeroHeader extends StatelessWidget {
  const LoginHeroHeader({super.key, this.compact = false});

  /// ย่อเหลือชื่อระบบบรรทัดเดียว — ใช้ตอนคีย์บอร์ดเปิด เพื่อให้ฟอร์มมีที่พอ ไม่ถูกคีย์บอร์ดทับ
  final bool compact;

  @override
  Widget build(BuildContext context) {
    if (compact) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(28, 6, 28, 0),
        child: Text(
          'WTMS',
          textAlign: TextAlign.center,
          style: GoogleFonts.prompt(
            fontSize: 20,
            fontWeight: FontWeight.w800,
            color: Colors.white,
            letterSpacing: 2.4,
            height: 1.2,
          ),
        ),
      );
    }
    return Padding(
      padding: const EdgeInsets.fromLTRB(28, 8, 28, 0),
      child: Column(
        children: [
          _logoMark(),
          const SizedBox(height: 20),
          Text(
            'WTMS',
            style: GoogleFonts.prompt(
              fontSize: 30,
              fontWeight: FontWeight.w800,
              color: Colors.white,
              letterSpacing: 3.2,
              height: 1.0,
            ),
          ),
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 5),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(999),
              border: Border.all(color: Colors.white.withValues(alpha: 0.22)),
            ),
            child: Text(
              'E-Manifest System',
              style: GoogleFonts.prompt(
                fontSize: 12,
                fontWeight: FontWeight.w600,
                color: Colors.white.withValues(alpha: 0.94),
                letterSpacing: 0.6,
                height: 1.2,
              ),
            ),
          ),
          const SizedBox(height: 14),
          Container(
            width: 40,
            height: 3,
            decoration: BoxDecoration(
              borderRadius: BorderRadius.circular(99),
              gradient: const LinearGradient(
                colors: [Color(0xFF7CB342), Color(0xFF4FC3F7)],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _logoMark() {
    return SizedBox(
      height: 64,
      child: Stack(
        alignment: Alignment.center,
        children: [
          ImageFiltered(
            imageFilter: ImageFilter.blur(sigmaX: 28, sigmaY: 28),
            child: Container(
              width: 180,
              height: 48,
              decoration: BoxDecoration(
                borderRadius: BorderRadius.circular(24),
                gradient: LinearGradient(
                  colors: [
                    const Color(0xFF7CB342).withValues(alpha: 0.35),
                    AppTheme.primary400.withValues(alpha: 0.25),
                  ],
                ),
              ),
            ),
          ),
          Image.asset(
            'images/logo-removebg-preview.png',
            height: 56,
            fit: BoxFit.contain,
            filterQuality: FilterQuality.high,
            errorBuilder: (_, __, ___) =>
                Image.asset('images/logo.png', height: 56, fit: BoxFit.contain),
          ),
        ],
      ),
    );
  }
}

/// Bottom sheet shell with drag handle and soft elevation.
class LoginFormSheet extends StatelessWidget {
  const LoginFormSheet({
    super.key,
    required this.child,
    this.footer,
    this.onRefresh,
  });

  final Widget child;
  final Widget? footer;
  final Future<void> Function()? onRefresh;

  @override
  Widget build(BuildContext context) {
    return Container(
      width: double.infinity,
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(32)),
        boxShadow: [
          BoxShadow(
            color: const Color(0xFF0A2E5C).withValues(alpha: 0.18),
            blurRadius: 32,
            offset: const Offset(0, -10),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          const SizedBox(height: 12),
          Center(
            child: Container(
              width: 40,
              height: 4,
              decoration: BoxDecoration(
                color: AppTheme.gray300,
                borderRadius: BorderRadius.circular(99),
              ),
            ),
          ),
          const SizedBox(height: 20),
          Expanded(
            child: RefreshIndicator(
              color: AppTheme.primary600,
              edgeOffset: 24,
              onRefresh: onRefresh ?? () async {},
              child: LayoutBuilder(
                builder: (context, constraints) {
                  return SingleChildScrollView(
                    keyboardDismissBehavior:
                        ScrollViewKeyboardDismissBehavior.onDrag,
                    physics: const AlwaysScrollableScrollPhysics(
                      parent: BouncingScrollPhysics(),
                    ),
                    child: ConstrainedBox(
                      constraints: BoxConstraints(
                        minHeight: constraints.maxHeight,
                      ),
                      child: Padding(
                        padding: const EdgeInsets.fromLTRB(24, 0, 24, 8),
                        child: child,
                      ),
                    ),
                  );
                },
              ),
            ),
          ),
          if (footer != null) footer!,
        ],
      ),
    );
  }
}
