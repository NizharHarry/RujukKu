import 'dart:math' as math;

import 'package:material_ui/material_ui.dart';

/// Gradien latar belakang aqua lembut untuk dashboard pasien.
class AquaBackground extends StatelessWidget {
  const AquaBackground({super.key});

  @override
  Widget build(BuildContext context) {
    return const DecoratedBox(
      decoration: BoxDecoration(
        gradient: LinearGradient(
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
          colors: [
            Color(0xFFF8FCFF),
            Color(0xFFEAF8FC),
            Color(0xFFDDF3F9),
            Color(0xFFF4FBFD),
          ],
        ),
      ),
    );
  }
}

/// Painter gelembung animasi transparan di belakang layar dashboard.
class BubblePainter extends CustomPainter {
  BubblePainter(this.animation) : super(repaint: animation);

  final Animation<double> animation;

  static const List<BubbleData> bubbles = [
    BubbleData(0.08, 0.15, 23, 0.80, 0.8),
    BubbleData(0.82, 0.12, 37, 0.55, 1.9),
    BubbleData(0.48, 0.28, 15, 0.90, 2.5),
    BubbleData(0.20, 0.45, 31, 0.65, 3.1),
    BubbleData(0.92, 0.38, 19, 0.85, 4.0),
    BubbleData(0.65, 0.55, 43, 0.42, 4.7),
    BubbleData(0.10, 0.72, 17, 0.95, 5.3),
    BubbleData(0.40, 0.82, 28, 0.60, 0.4),
    BubbleData(0.78, 0.75, 21, 0.75, 1.4),
    BubbleData(0.30, 0.10, 13, 1.00, 2.1),
    BubbleData(0.96, 0.90, 32, 0.52, 3.5),
    BubbleData(0.57, 0.94, 16, 0.88, 4.3),
  ];

  @override
  void paint(Canvas canvas, Size size) {
    final progress = animation.value * 2 * math.pi;

    for (final bubble in bubbles) {
      final x =
          size.width * (bubble.x + math.sin(progress + bubble.phase) * 0.025);
      final travel = (animation.value * bubble.speed) % 1.25;
      final y = size.height * ((bubble.y - travel + 1.25) % 1.25 - 0.10);

      _drawBubble(canvas, Offset(x, y), bubble.radius);
    }
  }

  void _drawBubble(Canvas canvas, Offset center, double radius) {
    final rect = Rect.fromCircle(center: center, radius: radius);

    final fillPaint = Paint()
      ..shader = RadialGradient(
        colors: [
          Colors.white.withValues(alpha: 0.02),
          const Color(0xFFBDEEFF).withValues(alpha: 0.09),
          const Color(0xFF80D5EC).withValues(alpha: 0.13),
          Colors.white.withValues(alpha: 0.03),
        ],
        stops: const [0.0, 0.58, 0.88, 1.0],
      ).createShader(rect);

    canvas.drawCircle(center, radius, fillPaint);

    final borderPaint = Paint()
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.5
      ..shader = const SweepGradient(
        colors: [
          Color(0xFFE9FFFF),
          Color(0xFF8EDCF4),
          Color(0xFFFFFFFF),
          Color(0xFF9EDFF1),
          Color(0xFFE9FFFF),
        ],
      ).createShader(rect);

    canvas.drawCircle(center, radius, borderPaint);

    final highlightPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.78)
      ..maskFilter = const MaskFilter.blur(BlurStyle.normal, 3);

    canvas.drawOval(
      Rect.fromCenter(
        center: Offset(center.dx - radius * 0.35, center.dy - radius * 0.65),
        width: radius * 0.55,
        height: radius * 0.13,
      ),
      highlightPaint,
    );

    canvas.drawCircle(
      Offset(center.dx + radius * 0.55, center.dy - radius * 0.42),
      radius * 0.06,
      Paint()..color = Colors.white.withValues(alpha: 0.55),
    );
  }

  @override
  bool shouldRepaint(covariant BubblePainter oldDelegate) {
    return oldDelegate.animation != animation;
  }
}

class BubbleData {
  const BubbleData(this.x, this.y, this.radius, this.speed, this.phase);

  final double x;
  final double y;
  final double radius;
  final double speed;
  final double phase;
}
