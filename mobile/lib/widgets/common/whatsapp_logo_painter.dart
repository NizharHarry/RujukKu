import 'dart:ui' as ui;

import 'package:material_ui/material_ui.dart';

/// Ikon vektor WhatsApp tanpa dependensi aset eksternal tambahan.
class WhatsAppLogoPainter extends CustomPainter {
  const WhatsAppLogoPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final scale = size.width / 24;
    canvas.save();
    canvas.scale(scale, scale);

    final logoPaint = Paint()
      ..color = Colors.white
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.1
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;

    final bubblePath = ui.Path()
      ..moveTo(12, 2.7)
      ..cubicTo(6.9, 2.7, 2.8, 6.6, 2.8, 11.5)
      ..cubicTo(2.8, 13.3, 3.4, 15.0, 4.4, 16.4)
      ..lineTo(3.2, 21.2)
      ..lineTo(8.1, 19.9)
      ..cubicTo(9.3, 20.5, 10.6, 20.8, 12, 20.8)
      ..cubicTo(17.1, 20.8, 21.2, 16.8, 21.2, 11.8)
      ..cubicTo(21.2, 6.8, 17.1, 2.7, 12, 2.7)
      ..close();
    canvas.drawPath(bubblePath, logoPaint);

    final phonePath = ui.Path()
      ..moveTo(8.2, 7.7)
      ..cubicTo(7.7, 8.2, 7.6, 8.9, 7.9, 9.7)
      ..cubicTo(9.0, 12.6, 11.3, 14.9, 14.3, 16.0)
      ..cubicTo(15.0, 16.3, 15.7, 16.1, 16.2, 15.5)
      ..lineTo(17.0, 14.4)
      ..lineTo(14.5, 12.8)
      ..lineTo(13.4, 14.0)
      ..cubicTo(12.0, 13.3, 10.8, 12.1, 10.1, 10.7)
      ..lineTo(11.3, 9.6)
      ..lineTo(9.7, 7.1)
      ..close();
    canvas.drawPath(phonePath, logoPaint);

    canvas.restore();
  }

  @override
  bool shouldRepaint(covariant WhatsAppLogoPainter oldDelegate) => false;
}
