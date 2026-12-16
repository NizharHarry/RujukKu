import 'package:material_ui/material_ui.dart';
import 'package:flutter_svg/flutter_svg.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../theme/app_colors.dart';
import '../../widgets/auth/auth_button.dart';
import '../../widgets/auth/auth_glass_card.dart';
import '../../widgets/auth/auth_text_field.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({
    super.key,
    required this.onLogin,
    required this.onActivate,
  });

  final VoidCallback onLogin;

  /// Mengaktifkan akun pasien memakai kode aktivasi dari fasilitas kesehatan.
  final Future<void> Function({
    required String activationCode,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) onActivate;

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();

  final _codeController = TextEditingController();
  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();

  bool _termsAccepted = false;
  bool _isSubmitting = false;

  @override
  void dispose() {
    _codeController.dispose();
    _emailController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    super.dispose();
  }

  Future<void> _handleRegister() async {
    if (_isSubmitting) return;

    FocusScope.of(context).unfocus();

    if (!_formKey.currentState!.validate()) {
      return;
    }

    if (!_termsAccepted) {
      _showMessage(
        'Silakan setujui Syarat & Ketentuan serta Kebijakan Privasi.',
      );
      return;
    }

    setState(() => _isSubmitting = true);

    try {
      await widget.onActivate(
        activationCode: _codeController.text,
        email: _emailController.text,
        password: _passwordController.text,
        passwordConfirmation: _confirmPasswordController.text,
      );
    } catch (error) {
      if (!mounted) return;
      final message = error.toString().replaceFirst(
        RegExp(r'^(AuthApiException|Exception):\s*'),
        '',
      );
      _showMessage(
        message.isEmpty ? 'Aktivasi akun gagal. Coba lagi.' : message,
      );
    } finally {
      if (mounted) setState(() => _isSubmitting = false);
    }
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(message),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  Widget _buildBrandHeader() {
    return Column(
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
                  fontSize: 26,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.8,
                ),
              ),
              TextSpan(
                text: 'Ku',
                style: GoogleFonts.epilogue(
                  color: AppColors.iceBlue,
                  fontSize: 26,
                  fontWeight: FontWeight.w700,
                  letterSpacing: -0.8,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 5),
        Text(
          'Aktivasi Akun',
          style: GoogleFonts.epilogue(
            color: AppColors.darkBlue,
            fontSize: 18,
            fontWeight: FontWeight.w600,
          ),
        ),
        const SizedBox(height: 5),
        Text(
          'Masukkan kode aktivasi dari puskesmas atau rumah sakit Anda, '
          'lalu buat email dan password untuk aplikasi.',
          textAlign: TextAlign.center,
          style: GoogleFonts.manrope(
            color: AppColors.secondaryText,
            fontSize: 11,
          ),
        ),
      ],
    );
  }

  Widget _buildTermsCheckbox() {
    return InkWell(
      onTap: () {
        setState(() {
          _termsAccepted = !_termsAccepted;
        });
      },
      borderRadius: BorderRadius.circular(8),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Checkbox(
            value: _termsAccepted,
            onChanged: (value) {
              setState(() {
                _termsAccepted = value ?? false;
              });
            },
            activeColor: AppColors.mistBlue,
            visualDensity: VisualDensity.compact,
            materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 8),
              child: RichText(
                text: TextSpan(
                  style: GoogleFonts.manrope(
                    color: AppColors.secondaryText,
                    fontSize: 10,
                    height: 1.5,
                  ),
                  children: [
                    const TextSpan(text: 'Saya menyetujui '),
                    TextSpan(
                      text: 'Syarat & Ketentuan',
                      style: GoogleFonts.manrope(
                        color: AppColors.mistBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const TextSpan(text: ' serta '),
                    TextSpan(
                      text: 'Kebijakan Privasi',
                      style: GoogleFonts.manrope(
                        color: AppColors.mistBlue,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                    const TextSpan(text: ' RujukKu.'),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildLoginNavigation() {
    return Row(
      mainAxisAlignment: MainAxisAlignment.center,
      children: [
        Text(
          'Sudah punya akun?',
          style: GoogleFonts.manrope(
            color: AppColors.secondaryText,
            fontSize: 11,
          ),
        ),
        TextButton(
          onPressed: widget.onLogin,
          style: TextButton.styleFrom(
            padding: const EdgeInsets.only(left: 6),
            minimumSize: Size.zero,
            tapTargetSize: MaterialTapTargetSize.shrinkWrap,
          ),
          child: Text(
            'Masuk',
            style: GoogleFonts.manrope(
              color: AppColors.mistBlue,
              fontSize: 12,
              fontWeight: FontWeight.w700,
              decoration: TextDecoration.underline,
              decorationColor: AppColors.mistBlue,
            ),
          ),
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      child: LayoutBuilder(
        builder: (context, constraints) {
          return SingleChildScrollView(
            physics: const BouncingScrollPhysics(),
            padding: const EdgeInsets.fromLTRB(20, 24, 20, 20),
            child: ConstrainedBox(
              constraints: BoxConstraints(
                minHeight: constraints.maxHeight - 44,
              ),
              child: IntrinsicHeight(
                child: Column(
                  children: [
                    const Spacer(),
                    Center(
                      child: ConstrainedBox(
                        constraints: const BoxConstraints(maxWidth: 390),
                        child: AuthGlassCard(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 22,
                            vertical: 24,
                          ),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              _buildBrandHeader(),
                              const SizedBox(height: 22),
                              Form(
                                key: _formKey,
                                child: Column(
                                  children: [
                                    AuthTextField(
                                      label: 'Kode Aktivasi',
                                      hint: 'Contoh: ABCDE-23456',
                                      prefixIcon: Icons.key_rounded,
                                      controller: _codeController,
                                      validator: (value) {
                                        final code = (value ?? '').replaceAll(
                                          RegExp(r'[^A-Za-z0-9]'),
                                          '',
                                        );
                                        if (code.isEmpty) {
                                          return 'Kode aktivasi wajib diisi.';
                                        }
                                        if (code.length < 10) {
                                          return 'Kode aktivasi tidak lengkap.';
                                        }
                                        return null;
                                      },
                                    ),
                                    const SizedBox(height: 13),
                                    AuthTextField(
                                      label: 'Email',
                                      hint: 'contoh@email.com',
                                      prefixIcon: Icons.mail_outline_rounded,
                                      controller: _emailController,
                                      keyboardType: TextInputType.emailAddress,
                                      validator: (value) {
                                        if (value == null ||
                                            value.trim().isEmpty) {
                                          return 'Email wajib diisi.';
                                        }

                                        final emailRegex = RegExp(
                                          r'^[^@\s]+@[^@\s]+\.[^@\s]+$',
                                        );

                                        if (!emailRegex.hasMatch(
                                          value.trim(),
                                        )) {
                                          return 'Format email tidak valid.';
                                        }

                                        return null;
                                      },
                                    ),
                                    const SizedBox(height: 13),
                                    AuthTextField(
                                      label: 'Password',
                                      hint: 'Minimal 8 karakter',
                                      prefixIcon: Icons.lock_outline_rounded,
                                      controller: _passwordController,
                                      obscureText: true,
                                      validator: (value) {
                                        if (value == null || value.isEmpty) {
                                          return 'Password wajib diisi.';
                                        }

                                        if (value.length < 8) {
                                          return 'Password minimal 8 karakter.';
                                        }

                                        return null;
                                      },
                                    ),
                                    const SizedBox(height: 13),
                                    AuthTextField(
                                      label: 'Konfirmasi Password',
                                      hint: 'Ulangi password',
                                      prefixIcon: Icons.verified_user_outlined,
                                      controller: _confirmPasswordController,
                                      obscureText: true,
                                      validator: (value) {
                                        if (value == null || value.isEmpty) {
                                          return 'Konfirmasi password wajib diisi.';
                                        }

                                        if (value != _passwordController.text) {
                                          return 'Password tidak sama.';
                                        }

                                        return null;
                                      },
                                    ),
                                    const SizedBox(height: 10),
                                    _buildTermsCheckbox(),
                                    const SizedBox(height: 14),
                                    AuthButton(
                                      label: _isSubmitting
                                          ? 'Memproses...'
                                          : 'Aktifkan Akun',
                                      onPressed: _isSubmitting
                                          ? null
                                          : _handleRegister,
                                    ),
                                    const SizedBox(height: 12),
                                    _buildLoginNavigation(),
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    const Spacer(),
                  ],
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}
