import 'dart:ui';

import 'package:material_ui/material_ui.dart';

class AuthGlassCard extends StatelessWidget {
  const AuthGlassCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.symmetric(horizontal: 20, vertical: 24),
  });

  final Widget child;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(28),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 28, sigmaY: 28),
        child: Container(
          width: double.infinity,
          padding: padding,
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Color.fromRGBO(255, 255, 255, 0.26),
                Color.fromRGBO(240, 249, 255, 0.16),
              ],
            ),
            borderRadius: BorderRadius.circular(28),
            border: Border.all(
              color: const Color.fromRGBO(255, 255, 255, 0.45),
            ),
            boxShadow: const [
              BoxShadow(
                color: Color.fromRGBO(40, 127, 165, 0.14),
                blurRadius: 48,
                offset: Offset(0, 20),
              ),
              BoxShadow(
                color: Color.fromRGBO(255, 255, 255, 0.20),
                blurRadius: 0,
                spreadRadius: 1,
              ),
            ],
          ),
          child: child,
        ),
      ),
    );
  }
}
