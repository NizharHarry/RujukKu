
import 'package:material_ui/material_ui.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../services/auth_service.dart';
import '../../theme/app_colors.dart';
import '../../widgets/background/animated_auth_background.dart';
import '../dashboard/dashboard_screen.dart';
import '../splash/splash_screen.dart';
import 'login_screen.dart';
import 'register_screen.dart';

enum AuthPage {
  splash,
  login,
  register,
  dashboard,
}

class AuthFlowScreen extends StatefulWidget {
  const AuthFlowScreen({super.key});

  @override
  State<AuthFlowScreen> createState() => _AuthFlowScreenState();
}

class _AuthFlowScreenState extends State<AuthFlowScreen> {
  final AuthService _authService = AuthService();

  AuthPage _currentPage = AuthPage.splash;

  bool _wordmarkVisible = false;
  bool _wordmarkAtLoginPosition = false;

  static const Duration _wordmarkMoveDuration =
      Duration(milliseconds: 1100);

  // =========================================================
  // SPLASH SCREEN
  // =========================================================

  Future<void> _handleSplashComplete() async {
    if (!mounted || _wordmarkVisible) return;

    setState(() {
      _wordmarkVisible = true;
    });

    await Future.delayed(
      const Duration(milliseconds: 350),
    );

    if (!mounted) return;

    setState(() {
      _wordmarkAtLoginPosition = true;
    });

    await Future.delayed(_wordmarkMoveDuration);

    if (!mounted) return;

    setState(() {
      _currentPage = AuthPage.login;
    });
  }

  // =========================================================
  // NAVIGATION
  // =========================================================

  void _showLogin() {
    if (!mounted) return;

    setState(() {
      _currentPage = AuthPage.login;
    });
  }

  void _showRegister() {
    setState(() {
      _currentPage = AuthPage.register;
    });
  }

  void _showDashboard() {
    FocusManager.instance.primaryFocus?.unfocus();

    setState(() {
      _currentPage = AuthPage.dashboard;
    });
  }

  // =========================================================
  // LOGIN WITH LARAVEL API
  // =========================================================

  Future<void> _handleLogin(
    String email,
    String password,
  ) async {
    await _authService.login(
      email: email,
      password: password,
    );

    if (!mounted) return;

    _showDashboard();
  }

  // AKTIVASI AKUN PASIEN (kode dari fasilitas kesehatan)
  Future<void> _handleActivation({
    required String activationCode,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    await _authService.activatePatient(
      activationCode: activationCode,
      email: email,
      password: password,
      passwordConfirmation: passwordConfirmation,
    );

    if (!mounted) return;

    _showDashboard();
  }

  // =========================================================
  // LOGOUT
  // =========================================================

  void _handleLogout() {
    FocusManager.instance.primaryFocus?.unfocus();

    setState(() {
      _currentPage = AuthPage.login;
      _showNotificationsPageReset();
    });
  }

  void _showNotificationsPageReset() {
    // Navigasi kembali dikendalikan oleh AuthFlowScreen.
  }

  // =========================================================
  // PAGE BUILDER
  // =========================================================

  Widget _buildCurrentPage() {
    switch (_currentPage) {
      case AuthPage.splash:
        return SplashScreen(
          key: const ValueKey('splash'),
          onAnimationComplete: _handleSplashComplete,
        );

      case AuthPage.login:
        return LoginScreen(
          key: const ValueKey('login'),
          onRegister: _showRegister,
          onLoginSuccess: _handleLogin,
        );

      case AuthPage.register:
        return RegisterScreen(
          key: const ValueKey('register'),
          onLogin: _showLogin,
          onActivate: _handleActivation,
        );

      case AuthPage.dashboard:
        return DashboardScreen(
          key: const ValueKey('dashboard'),
          onLogout: _handleLogout,
        );
    }
  }

  // =========================================================
  // BUILD
  // =========================================================

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.cloudWhite,
      body: Stack(
        children: [
          Positioned.fill(
            child: AnimatedAuthBackground(
              child: SizedBox.expand(
                child: AnimatedSwitcher(
                  duration: const Duration(milliseconds: 800),
                  switchInCurve: Curves.easeOutCubic,
                  switchOutCurve: Curves.easeInCubic,
                  transitionBuilder: (child, animation) {
                    final slide = Tween<Offset>(
                      begin: const Offset(0, 0.025),
                      end: Offset.zero,
                    ).animate(animation);

                    return FadeTransition(
                      opacity: animation,
                      child: SlideTransition(
                        position: slide,
                        child: child,
                      ),
                    );
                  },
                  child: _buildCurrentPage(),
                ),
              ),
            ),
          ),

          // Animated RujukKu wordmark.
          Positioned.fill(
            child: IgnorePointer(
              child: AnimatedAlign(
                duration: _wordmarkMoveDuration,
                curve: Curves.easeInOutCubic,
                alignment: _wordmarkAtLoginPosition
                    ? const Alignment(0, -0.405)
                    : const Alignment(0, 0.24),
                child: AnimatedOpacity(
                  duration: const Duration(milliseconds: 450),
                  curve: Curves.easeInOut,
                  opacity:
                      _wordmarkVisible &&
                              _currentPage == AuthPage.splash
                          ? 1
                          : 0,
                  child: AnimatedScale(
                    duration: _wordmarkMoveDuration,
                    curve: Curves.easeInOutCubic,
                    scale: _wordmarkAtLoginPosition ? 0.875 : 1.0,
                    child: RichText(
                      text: TextSpan(
                        children: [
                          TextSpan(
                            text: 'Rujuk',
                            style: GoogleFonts.epilogue(
                              color: AppColors.mistBlue,
                              fontSize: 32,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -1.1,
                            ),
                          ),
                          TextSpan(
                            text: 'Ku',
                            style: GoogleFonts.epilogue(
                              color: AppColors.iceBlue,
                              fontSize: 32,
                              fontWeight: FontWeight.w700,
                              letterSpacing: -1.1,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
