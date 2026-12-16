
import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../theme/app_colors.dart';
import '../../widgets/auth/auth_button.dart';
import '../../widgets/auth/auth_glass_card.dart';
import '../../widgets/auth/auth_text_field.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({
    super.key,
    required this.onRegister,
    required this.onLoginSuccess,
  });

  final VoidCallback onRegister;

  // Callback untuk login menggunakan Laravel API.
  final Future<void> Function(
    String email,
    String password,
  ) onLoginSuccess;

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  // =========================================================
  // FORM CONTROLLERS
  // =========================================================

  final _formKey = GlobalKey<FormState>();

  final _identifierController = TextEditingController();
  final _passwordController = TextEditingController();

  bool _rememberMe = false;
  bool _isLoading = false;

  // =========================================================
  // DISPOSE
  // =========================================================

  @override
  void dispose() {
    _identifierController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  // =========================================================
  // LOGIN HANDLER
  // =========================================================

  Future<void> _handleLogin() async {
    FocusScope.of(context).unfocus();

    if (_isLoading) return;

    if (!_formKey.currentState!.validate()) {
      return;
    }

    setState(() {
      _isLoading = true;
    });

    try {
      // Kirim email dan password ke AuthService
      // melalui callback dari AuthFlowScreen.
      await widget.onLoginSuccess(
        _identifierController.text.trim(),
        _passwordController.text,
      );

      // Navigasi dashboard ditangani oleh AuthFlowScreen.
    } catch (error) {
      if (!mounted) return;

      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(
            error.toString(),
            style: GoogleFonts.manrope(
              fontSize: 12,
              fontWeight: FontWeight.w600,
            ),
          ),
          behavior: SnackBarBehavior.floating,
          margin: const EdgeInsets.all(16),
        ),
      );
    } finally {
      if (mounted) {
        setState(() {
          _isLoading = false;
        });
      }
    }
  }

  // =========================================================
  // FORGOT PASSWORD
  // =========================================================

  void _handleForgotPassword() {
    ScaffoldMessenger.of(context).showSnackBar(
      const SnackBar(
        content: Text(
          'Fitur Lupa Password akan dibuat pada tahap berikutnya.',
        ),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  // =========================================================
  // BRAND HEADER
  // =========================================================

  Widget _buildBrandHeader() {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          width: 64,
          height: 64,
          padding: const EdgeInsets.all(8),
          decoration: BoxDecoration(
            color: const Color.fromRGBO(255, 255, 255, 0.6),
            shape: BoxShape.circle,
            border: Border.all(
              color: const Color.fromRGBO(255, 255, 255, 0.85),
              width: 1.5,
            ),
            boxShadow: const [
              BoxShadow(
                color: Color.fromRGBO(40, 127, 165, 0.2),
                blurRadius: 20,
                offset: Offset(0, 8),
              ),
            ],
          ),
          child: SvgPicture.asset(
            'assets/images/ambulance.svg',
            fit: BoxFit.contain,
          ),
        ),

        const SizedBox(height: 10),

        RichText(
          text: TextSpan(
            children: [
              TextSpan(
                text: 'Rujuk',
                style: GoogleFonts.epilogue(
                  color: AppColors.mistBlue,
                  fontSize: 28,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.9,
                ),
              ),
              TextSpan(
                text: 'Ku',
                style: GoogleFonts.epilogue(
                  color: AppColors.iceBlue,
                  fontSize: 28,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.9,
                ),
              ),
            ],
          ),
        ),

        const SizedBox(height: 5),

        Text(
          'Selamat Datang!',
          textAlign: TextAlign.center,
          style: GoogleFonts.epilogue(
            color: AppColors.darkBlue,
            fontSize: 22,
            fontWeight: FontWeight.w600,
          ),
        ),

        const SizedBox(height: 5),

        Text(
          'Masuk untuk melanjutkan layanan kesehatan Anda.',
          textAlign: TextAlign.center,
          style: GoogleFonts.manrope(
            color: AppColors.secondaryText,
            fontSize: 12,
          ),
        ),
      ],
    );
  }

  // =========================================================
  // REMEMBER ME AND FORGOT PASSWORD
  // =========================================================

  Widget _buildRememberAndForgot() {
    return Row(
      children: [
        Expanded(
          child: InkWell(
            onTap: _isLoading
                ? null
                : () {
                    setState(() {
                      _rememberMe = !_rememberMe;
                    });
                  },
            borderRadius: BorderRadius.circular(8),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Checkbox(
                  value: _rememberMe,
                  onChanged: _isLoading
                      ? null
                      : (value) {
                          setState(() {
                            _rememberMe = value ?? false;
                          });
                        },
                  activeColor: AppColors.mistBlue,
                  visualDensity: VisualDensity.compact,
                  materialTapTargetSize:
                      MaterialTapTargetSize.shrinkWrap,
                ),
                Flexible(
                  child: Text(
                    'Ingat Saya',
                    style: GoogleFonts.manrope(
                      color: AppColors.secondaryText,
                      fontSize: 12,
                    ),
                  ),
                ),
              ],
            ),
          ),
        ),

        TextButton(
          onPressed: _isLoading ? null : _handleForgotPassword,
          style: TextButton.styleFrom(
            padding: EdgeInsets.zero,
            minimumSize: Size.zero,
            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
          ),
          child: Text(
            'Lupa Password?',
            style: GoogleFonts.manrope(
              color: AppColors.mistBlue,
              fontSize: 12,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }

  // =========================================================
  // REGISTER DIVIDER
  // =========================================================

  Widget _buildRegisterDivider() {
    return Row(
      children: [
        const Expanded(
          child: Divider(
            color: Color(0xFFD1ECFF),
            thickness: 1,
          ),
        ),

        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 12),
          child: Text(
            'BELUM PUNYA AKUN?',
            style: GoogleFonts.manrope(
              color: AppColors.secondaryText,
              fontSize: 10,
              fontWeight: FontWeight.w700,
              letterSpacing: 0.8,
            ),
          ),
        ),

        const Expanded(
          child: Divider(
            color: Color(0xFFD1ECFF),
            thickness: 1,
          ),
        ),
      ],
    );
  }

  // =========================================================
  // REGISTER BUTTON
  // =========================================================

  Widget _buildRegisterButton() {
    return SizedBox(
      width: double.infinity,
      height: 46,
      child: OutlinedButton.icon(
        onPressed: _isLoading ? null : widget.onRegister,
        icon: const Icon(
          Icons.person_add_alt_1_rounded,
          size: 18,
        ),
        label: Text(
          'Daftar Sekarang',
          style: GoogleFonts.manrope(
            fontSize: 14,
            fontWeight: FontWeight.w700,
          ),
        ),
        style: OutlinedButton.styleFrom(
          foregroundColor: AppColors.mistBlue,
          backgroundColor:
              const Color(0xFFE9F5FF).withValues(alpha: 0.7),
          side: BorderSide.none,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(30),
          ),
        ),
      ),
    );
  }

  // =========================================================
  // BUILD
  // =========================================================

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: LayoutBuilder(
        builder: (context, constraints) {
          final isCompactHeight = constraints.maxHeight < 650;

          return SingleChildScrollView(
            physics: const BouncingScrollPhysics(),
            padding: EdgeInsets.symmetric(
              horizontal: 20,
              vertical: isCompactHeight ? 12 : 24,
            ),
            child: Center(
              child: ConstrainedBox(
                constraints: const BoxConstraints(
                  maxWidth: 560,
                ),
                child: AuthGlassCard(
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      _buildBrandHeader(),

                      SizedBox(
                        height: isCompactHeight ? 18 : 25,
                      ),

                      // =====================================
                      // LOGIN FORM
                      // =====================================

                      Form(
                        key: _formKey,
                        child: Column(
                          children: [
                            AuthTextField(
                              label: 'Email',
                              hint: 'nama@email.com',
                              prefixIcon: Icons.mail_outline_rounded,
                              controller: _identifierController,
                              keyboardType: TextInputType.emailAddress,
                              validator: (value) {
                                if (value == null ||
                                    value.trim().isEmpty) {
                                  return 'Email wajib diisi.';
                                }

                                if (!RegExp(
                                  r'^[^@\s]+@[^@\s]+\.[^@\s]+$',
                                ).hasMatch(value.trim())) {
                                  return 'Format email tidak valid.';
                                }

                                return null;
                              },
                            ),

                            const SizedBox(height: 17),

                            AuthTextField(
                              label: 'Password',
                              hint: 'Masukkan kata sandi',
                              prefixIcon: Icons.lock_outline_rounded,
                              controller: _passwordController,
                              obscureText: true,
                              validator: (value) {
                                if (value == null || value.isEmpty) {
                                  return 'Password wajib diisi.';
                                }

                                return null;
                              },
                            ),

                            const SizedBox(height: 8),

                            _buildRememberAndForgot(),

                            const SizedBox(height: 12),

                            // =================================
                            // LOGIN BUTTON
                            // =================================

                            AuthButton(
                              label: _isLoading
                                  ? 'Memeriksa...'
                                  : 'Masuk',
                              onPressed: _isLoading
                                  ? () {}
                                  : _handleLogin,
                            ),
                          ],
                        ),
                      ),

                      SizedBox(
                        height: isCompactHeight ? 18 : 25,
                      ),

                      _buildRegisterDivider(),

                      const SizedBox(height: 20),

                      _buildRegisterButton(),
                    ],
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
