import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

import '../../theme/app_colors.dart';

class AnimatedAuthBackground extends StatefulWidget {
  const AnimatedAuthBackground({super.key, this.child});

  final Widget? child;

  @override
  State<AnimatedAuthBackground> createState() => _AnimatedAuthBackgroundState();
}

class _AnimatedAuthBackgroundState extends State<AnimatedAuthBackground>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;

  @override
  void initState() {
    super.initState();

    _controller = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 10),
    )..repeat();
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return SizedBox.expand(
      child: AnimatedBuilder(
        animation: _controller,
        builder: (context, _) {
          return CustomPaint(
            painter: _AnimatedAuthBackgroundPainter(
              progress: _controller.value,
            ),
            child: widget.child,
          );
        },
      ),
    );
  }
}

class _AnimatedAuthBackgroundPainter extends CustomPainter {
  const _AnimatedAuthBackgroundPainter({required this.progress});

  final double progress;

  double get _phase => progress * 2 * math.pi;

  @override
  void paint(Canvas canvas, Size size) {
    canvas.drawRect(Offset.zero & size, Paint()..color = AppColors.cloudWhite);

    _drawGlows(canvas, size);
    _drawMedicalPlus(canvas, size);
    _drawWaves(canvas, size);
  }

  // --------------------------------------------------
  // MOVING BLUE GLOW
  // --------------------------------------------------

  void _drawGlows(Canvas canvas, Size size) {
    void glow({
      required Offset center,
      required double radius,
      required Color color,
      required double opacity,
    }) {
      final paint = Paint()
        ..shader = RadialGradient(
          colors: [
            color.withValues(alpha: opacity),
            color.withValues(alpha: 0),
          ],
        ).createShader(Rect.fromCircle(center: center, radius: radius));

      canvas.drawCircle(center, radius, paint);
    }

    glow(
      center: Offset(
        -size.width * 0.02 + math.sin(_phase) * size.width * 0.045,
        size.height * 0.05 + math.cos(_phase) * size.height * 0.025,
      ),
      radius: size.width * 0.68,
      color: AppColors.lightBlue,
      opacity: 0.95,
    );

    glow(
      center: Offset(
        size.width * 0.84 + math.cos(_phase + 1.5) * size.width * 0.045,
        size.height * 0.84 + math.sin(_phase + 1.5) * size.height * 0.035,
      ),
      radius: size.width * 0.70,
      color: AppColors.softBlue,
      opacity: 0.80,
    );

    glow(
      center: Offset(
        size.width * 0.15 + math.sin(_phase + 3) * size.width * 0.055,
        size.height * 0.80 + math.cos(_phase + 3) * size.height * 0.04,
      ),
      radius: size.width * 0.50,
      color: AppColors.iceBlue,
      opacity: 0.22,
    );
  }

  // --------------------------------------------------
  // FLOATING MEDICAL PLUS
  // --------------------------------------------------

  void _drawMedicalPlus(Canvas canvas, Size size) {
    _drawPlus(
      canvas,
      Offset(
        size.width * 0.865 + math.cos(_phase) * 9,
        size.height * 0.15 + math.sin(_phase) * 17,
      ),
      size.width * 0.041,
      AppColors.iceBlue.withValues(
        alpha: 0.17 + 0.11 * (0.5 + 0.5 * math.sin(_phase)),
      ),
    );

    _drawPlus(
      canvas,
      Offset(
        size.width * 0.12 + math.sin(_phase + 1.5) * 13,
        size.height * 0.27 + math.cos(_phase + 1.5) * 12,
      ),
      size.width * 0.028,
      AppColors.mistBlue.withValues(
        alpha: 0.14 + 0.10 * (0.5 + 0.5 * math.sin(_phase + 1.5)),
      ),
    );

    _drawPlus(
      canvas,
      Offset(
        size.width * 0.85 + math.cos(_phase + 3) * 11,
        size.height * 0.77 + math.sin(_phase + 3) * 16,
      ),
      size.width * 0.035,
      AppColors.mistBlue.withValues(
        alpha: 0.14 + 0.10 * (0.5 + 0.5 * math.sin(_phase + 3)),
      ),
    );
  }

  void _drawPlus(Canvas canvas, Offset center, double arm, Color color) {
    final thickness = arm * 0.34;

    final path = Path()
      ..addRect(Rect.fromCenter(center: center, width: thickness, height: arm))
      ..addRect(Rect.fromCenter(center: center, width: arm, height: thickness));

    canvas.drawPath(path, Paint()..color = color);
  }

  // --------------------------------------------------
  // FLOWING WAVES
  // --------------------------------------------------

  void _drawWaves(Canvas canvas, Size size) {
    final top = size.height - size.height * 0.19;
    final waveHeight = size.height * 0.19;

    final sx = size.width / 393;
    final sy = waveHeight / 176;

    Path makeWave({
      required List<Offset> points,
      required double phaseOffset,
      required double amplitude,
      required double horizontalMovement,
    }) {
      final path = Path();

      Offset animatedPoint(int index) {
        final point = points[index];

        final wavePhase = _phase + phaseOffset + index * 0.75;

        final horizontalOffset = math.sin(wavePhase) * horizontalMovement;

        final verticalOffset = math.sin(wavePhase + 0.8) * amplitude;

        return Offset(
          point.dx * sx + horizontalOffset,
          top + point.dy * sy + verticalOffset,
        );
      }

      path.moveTo(animatedPoint(0).dx, animatedPoint(0).dy);

      for (int i = 1; i + 2 < points.length; i += 3) {
        final p1 = animatedPoint(i);
        final p2 = animatedPoint(i + 1);
        final p3 = animatedPoint(i + 2);

        path.cubicTo(p1.dx, p1.dy, p2.dx, p2.dy, p3.dx, p3.dy);
      }

      path
        ..lineTo(size.width, size.height)
        ..lineTo(0, size.height)
        ..close();

      return path;
    }

    // Layer 1: gelombang paling belakang
    final wave1 = makeWave(
      points: const [
        Offset(0, 96),
        Offset(65, 64),
        Offset(130, 128),
        Offset(196, 104),
        Offset(262, 80),
        Offset(328, 40),
        Offset(393, 72),
      ],
      phaseOffset: 0,
      amplitude: 9,
      horizontalMovement: 9,
    );

    // Layer 2: gelombang tengah
    final wave2 = makeWave(
      points: const [
        Offset(0, 124),
        Offset(80, 148),
        Offset(150, 92),
        Offset(230, 112),
        Offset(300, 130),
        Offset(350, 100),
        Offset(393, 116),
      ],
      phaseOffset: 1.8,
      amplitude: 12,
      horizontalMovement: 13,
    );

    // Layer 3: gelombang depan
    final wave3 = makeWave(
      points: const [
        Offset(0, 148),
        Offset(95, 130),
        Offset(185, 162),
        Offset(280, 144),
        Offset(335, 134),
        Offset(368, 142),
        Offset(393, 150),
      ],
      phaseOffset: 3.4,
      amplitude: 7,
      horizontalMovement: 7,
    );

    canvas.drawPath(
      wave1,
      Paint()..color = AppColors.lightBlue.withValues(alpha: 0.88),
    );

    canvas.drawPath(
      wave2,
      Paint()..color = AppColors.softBlue.withValues(alpha: 0.60),
    );

    canvas.drawPath(
      wave3,
      Paint()..color = AppColors.iceBlue.withValues(alpha: 0.19),
    );
  }

  @override
  bool shouldRepaint(covariant _AnimatedAuthBackgroundPainter oldDelegate) {
    return oldDelegate.progress != progress;
  }
}
