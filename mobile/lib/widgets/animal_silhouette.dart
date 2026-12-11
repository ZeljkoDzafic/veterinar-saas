import 'package:flutter/material.dart';

import '../models/animal.dart';

/// Jednostavne line-art siluete (CustomPainter, bez stock clipart-a): ukras ID kartice i prazna stanja.
/// Crtež je u kvadratu 100x100 i skalira se na zadanu veličinu.
class AnimalSilhouette extends StatelessWidget {
  const AnimalSilhouette({super.key, required this.kind, this.size = 64, this.color, this.strokeWidth = 2.4});

  final PetSilhouette kind;
  final double size;
  final Color? color;
  final double strokeWidth;

  @override
  Widget build(BuildContext context) {
    return CustomPaint(
      size: Size.square(size),
      painter: SilhouettePainter(kind, color ?? Theme.of(context).colorScheme.primary, strokeWidth),
    );
  }
}

class SilhouettePainter extends CustomPainter {
  SilhouettePainter(this.kind, this.color, this.strokeWidth);

  final PetSilhouette kind;
  final Color color;
  final double strokeWidth;

  @override
  void paint(Canvas canvas, Size size) {
    final double s = size.width / 100;
    canvas.scale(s);
    final Paint line = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = strokeWidth / s
      ..strokeCap = StrokeCap.round
      ..strokeJoin = StrokeJoin.round;
    final Paint dot = Paint()..color = color;
    switch (kind) {
      case PetSilhouette.cat:
        _cat(canvas, line, dot);
      case PetSilhouette.dog:
        _dog(canvas, line, dot);
      case PetSilhouette.cow:
        _cow(canvas, line, dot);
      case PetSilhouette.horse:
        _horse(canvas, line, dot);
      case PetSilhouette.other:
        _paw(canvas, line, dot);
    }
  }

  void _cat(Canvas c, Paint line, Paint dot) {
    final Path head = Path()
      ..moveTo(22, 40)
      ..lineTo(24, 14)
      ..lineTo(42, 28)
      ..quadraticBezierTo(50, 26, 58, 28)
      ..lineTo(76, 14)
      ..lineTo(78, 40)
      ..quadraticBezierTo(86, 52, 80, 66)
      ..quadraticBezierTo(70, 86, 50, 86)
      ..quadraticBezierTo(30, 86, 20, 66)
      ..quadraticBezierTo(14, 52, 22, 40)
      ..close();
    c.drawPath(head, line);
    c.drawCircle(const Offset(38, 52), 3, dot);
    c.drawCircle(const Offset(62, 52), 3, dot);
    c.drawPath(Path()..moveTo(46, 62)..lineTo(54, 62)..lineTo(50, 67)..close(), line);
    c.drawPath(Path()..moveTo(50, 67)..quadraticBezierTo(46, 74, 41, 71), line);
    c.drawPath(Path()..moveTo(50, 67)..quadraticBezierTo(54, 74, 59, 71), line);
    for (final double dy in <double>[-3, 3]) {
      c.drawLine(Offset(34, 64 + dy), Offset(14, 62 + dy * 2), line);
      c.drawLine(Offset(66, 64 + dy), Offset(86, 62 + dy * 2), line);
    }
  }

  void _dog(Canvas c, Paint line, Paint dot) {
    final Path head = Path()
      ..moveTo(32, 30)
      ..quadraticBezierTo(50, 20, 68, 30)
      ..quadraticBezierTo(74, 50, 66, 70)
      ..quadraticBezierTo(58, 88, 50, 88)
      ..quadraticBezierTo(42, 88, 34, 70)
      ..quadraticBezierTo(26, 50, 32, 30)
      ..close();
    c.drawPath(head, line);
    c.drawPath(
        Path()
          ..moveTo(32, 30)
          ..quadraticBezierTo(14, 28, 12, 52)
          ..quadraticBezierTo(12, 66, 26, 62),
        line);
    c.drawPath(
        Path()
          ..moveTo(68, 30)
          ..quadraticBezierTo(86, 28, 88, 52)
          ..quadraticBezierTo(88, 66, 74, 62),
        line);
    c.drawCircle(const Offset(40, 46), 3, dot);
    c.drawCircle(const Offset(60, 46), 3, dot);
    c.drawOval(Rect.fromCenter(center: const Offset(50, 68), width: 14, height: 10), dot);
    c.drawLine(const Offset(50, 73), const Offset(50, 80), line);
  }

  void _cow(Canvas c, Paint line, Paint dot) {
    c.drawPath(Path()..moveTo(30, 28)..quadraticBezierTo(18, 24, 14, 10), line);
    c.drawPath(Path()..moveTo(70, 28)..quadraticBezierTo(82, 24, 86, 10), line);
    c.drawPath(
        Path()
          ..moveTo(30, 28)
          ..quadraticBezierTo(50, 20, 70, 28)
          ..quadraticBezierTo(72, 50, 68, 62)
          ..lineTo(66, 84)
          ..quadraticBezierTo(50, 94, 34, 84)
          ..lineTo(32, 62)
          ..quadraticBezierTo(28, 50, 30, 28)
          ..close(),
        line);
    c.drawOval(Rect.fromCenter(center: const Offset(18, 40), width: 18, height: 10), line);
    c.drawOval(Rect.fromCenter(center: const Offset(82, 40), width: 18, height: 10), line);
    c.drawCircle(const Offset(40, 46), 3, dot);
    c.drawCircle(const Offset(60, 46), 3, dot);
    c.drawOval(Rect.fromCenter(center: const Offset(50, 74), width: 28, height: 16), line);
    c.drawCircle(const Offset(45, 74), 2, dot);
    c.drawCircle(const Offset(55, 74), 2, dot);
  }

  void _horse(Canvas c, Paint line, Paint dot) {
    final Path head = Path()
      ..moveTo(36, 12)
      ..lineTo(40, 26)
      ..quadraticBezierTo(60, 24, 66, 44)
      ..quadraticBezierTo(72, 62, 76, 74)
      ..quadraticBezierTo(80, 88, 68, 88)
      ..quadraticBezierTo(58, 88, 56, 78)
      ..quadraticBezierTo(46, 70, 40, 56)
      ..quadraticBezierTo(32, 40, 28, 26)
      ..close();
    c.drawPath(head, line);
    c.drawPath(Path()..moveTo(28, 26)..quadraticBezierTo(16, 34, 18, 60), line);
    c.drawPath(Path()..moveTo(26, 36)..quadraticBezierTo(18, 44, 22, 64), line);
    c.drawCircle(const Offset(52, 42), 3, dot);
    c.drawCircle(const Offset(70, 80), 1.8, dot);
  }

  void _paw(Canvas c, Paint line, Paint dot) {
    c.drawOval(Rect.fromCenter(center: const Offset(26, 42), width: 16, height: 22), line);
    c.drawOval(Rect.fromCenter(center: const Offset(42, 26), width: 16, height: 22), line);
    c.drawOval(Rect.fromCenter(center: const Offset(58, 26), width: 16, height: 22), line);
    c.drawOval(Rect.fromCenter(center: const Offset(74, 42), width: 16, height: 22), line);
    final Path pad = Path()
      ..moveTo(50, 46)
      ..quadraticBezierTo(70, 48, 74, 68)
      ..quadraticBezierTo(76, 84, 62, 82)
      ..quadraticBezierTo(50, 78, 38, 82)
      ..quadraticBezierTo(24, 84, 26, 68)
      ..quadraticBezierTo(30, 48, 50, 46)
      ..close();
    c.drawPath(pad, line);
  }

  @override
  bool shouldRepaint(SilhouettePainter old) => old.kind != kind || old.color != color || old.strokeWidth != strokeWidth;
}
