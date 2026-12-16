import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_svg/flutter_svg.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({
    super.key,
    this.onAnimationComplete,
    this.animationDuration = const Duration(milliseconds: 1800),
  });

  final VoidCallback? onAnimationComplete;
  final Duration animationDuration;

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _driveController;

  late final Animation<double> _drive;
  late final Animation<double> _bodyBounce;

  bool _completionSent = false;

  @override
  void initState() {
    super.initState();

    SystemChrome.setSystemUIOverlayStyle(
      const SystemUiOverlayStyle(
        statusBarColor: Color(0xFFF8FCFF),
        statusBarIconBrightness: Brightness.dark,
        systemNavigationBarColor: Color(0xFFF8FCFF),
        systemNavigationBarIconBrightness: Brightness.dark,
      ),
    );

    _driveController = AnimationController(
      vsync: this,
      duration: widget.animationDuration,
    );

    _drive = Tween<double>(begin: -1.45, end: 0.0).animate(
      CurvedAnimation(parent: _driveController, curve: Curves.easeOutCubic),
    );

    _bodyBounce = TweenSequence<double>([
      TweenSequenceItem<double>(
        tween: Tween<double>(
          begin: 0.0,
          end: -3.0,
        ).chain(CurveTween(curve: Curves.easeOut)),
        weight: 45,
      ),
      TweenSequenceItem<double>(
        tween: Tween<double>(
          begin: -3.0,
          end: 0.0,
        ).chain(CurveTween(curve: Curves.easeIn)),
        weight: 55,
      ),
    ]).animate(_driveController);

    _driveController.addStatusListener((status) {
      if (status == AnimationStatus.completed && !_completionSent) {
        _completionSent = true;
        widget.onAnimationComplete?.call();
      }
    });

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _driveController.forward();
      }
    });
  }

  @override
  void dispose() {
    _driveController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return SizedBox.expand(
      child: LayoutBuilder(
        builder: (context, constraints) {
          final width = constraints.maxWidth;
          final height = constraints.maxHeight;

          final ambulanceWidth = (width * 0.56).clamp(220.0, 390.0).toDouble();

          return Stack(
            clipBehavior: Clip.hardEdge,
            children: [
              Positioned.fill(
                child: Center(
                  child: Transform.translate(
                    offset: Offset(0, -height * 0.015),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        AnimatedBuilder(
                          animation: _driveController,
                          builder: (context, child) {
                            return Transform.translate(
                              offset: Offset(
                                _drive.value * width,
                                _bodyBounce.value,
                              ),
                              child: SizedBox(
                                width: ambulanceWidth,
                                child: SvgPicture.asset(
                                  'assets/images/ambulance.svg',
                                  width: ambulanceWidth,
                                  fit: BoxFit.contain,
                                  alignment: Alignment.center,
                                  placeholderBuilder: (context) {
                                    return SizedBox(
                                      width: ambulanceWidth,
                                      height: ambulanceWidth * 0.58,
                                    );
                                  },
                                ),
                              ),
                            );
                          },
                        ),

                        const SizedBox(height: 24),

                        // Ruang ini mempertahankan posisi ambulans.
                        // Wordmark sekarang ditampilkan oleh AuthFlowScreen.
                        const SizedBox(height: 40),
                      ],
                    ),
                  ),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
