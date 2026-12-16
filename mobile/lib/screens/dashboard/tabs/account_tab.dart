import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../../widgets/common/dashboard_primitives.dart';
import '../../../widgets/dashboard/dashboard_header.dart';

/// Tab 5 (Akun): ringkasan profil pasien, kepesertaan BPJS, pengaturan, dan keluar.
class AccountTab extends StatelessWidget {
  const AccountTab({
    super.key,
    required this.profileName,
    required this.profileBirthDate,
    required this.profileGender,
    required this.profilePhone,
    required this.profileAddress,
    required this.notificationsEnabled,
    required this.reminderEnabled,
    required this.hasUnreadNotifications,
    required this.onNotificationsTap,
    required this.onProfileTap,
    required this.onEditProfile,
    required this.onNotificationsEnabledChanged,
    required this.onReminderEnabledChanged,
    required this.onMessage,
    required this.onConfirmLogout,
  });

  final String profileName;
  final String profileBirthDate;
  final String profileGender;
  final String profilePhone;
  final String profileAddress;
  final bool notificationsEnabled;
  final bool reminderEnabled;
  final bool hasUnreadNotifications;
  final VoidCallback onNotificationsTap;
  final VoidCallback onProfileTap;
  final VoidCallback onEditProfile;
  final ValueChanged<bool> onNotificationsEnabledChanged;
  final ValueChanged<bool> onReminderEnabledChanged;
  final ValueChanged<String> onMessage;
  final VoidCallback onConfirmLogout;

  String _profileValue(String value) =>
      value.trim().isEmpty ? 'Belum diisi' : value.trim();

  @override
  Widget build(BuildContext context) {
    final genderValue = _profileValue(profileGender);

    return DashboardScrollPage(
      children: [
        DashboardHeader(
          hasUnreadNotifications: hasUnreadNotifications,
          onNotificationsTap: onNotificationsTap,
          onProfileTap: onProfileTap,
        ),
        const SizedBox(height: 20),
        const DashboardPageIntro(
          title: 'Akun Saya',
          subtitle: 'Kelola informasi pribadi dan preferensi aplikasi.',
          icon: Icons.manage_accounts_rounded,
        ),
        GlassSurface(
          padding: 16,
          radius: 22,
          child: Row(
            children: [
              Container(
                width: 66,
                height: 66,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: [
                      DashboardColors.iceBlue.withValues(alpha: 0.35),
                      DashboardColors.mistBlue.withValues(alpha: 0.14),
                    ],
                  ),
                  shape: BoxShape.circle,
                  border: Border.all(color: Colors.white, width: 2),
                ),
                child: const Icon(
                  Icons.person_rounded,
                  color: DashboardColors.mistBlue,
                  size: 35,
                ),
              ),
              const SizedBox(width: 13),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      profileName,
                      style: GoogleFonts.epilogue(
                        color: DashboardColors.darkBlue,
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Pasien terdaftar',
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                    const SizedBox(height: 7),
                    const DashboardSmallStatusPill('Akun terverifikasi'),
                  ],
                ),
              ),
              IconButton(
                tooltip: 'Edit profil',
                onPressed: onEditProfile,
                icon: const Icon(
                  Icons.edit_outlined,
                  color: DashboardColors.mistBlue,
                  size: 20,
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const DashboardSectionTitle('Informasi Pribadi'),
        const SizedBox(height: 9),
        GlassSurface(
          padding: 14,
          child: Column(
            children: [
              _ProfileInfoRow(
                label: 'Nama lengkap',
                value: profileName,
                icon: Icons.person_outline_rounded,
              ),
              _ProfileInfoRow(
                label: 'Tanggal lahir',
                value: _profileValue(profileBirthDate),
                icon: Icons.cake_outlined,
              ),
              _ProfileInfoRow(
                label: 'Jenis kelamin',
                value: genderValue,
                icon: Icons.wc_rounded,
              ),
              _ProfileInfoRow(
                label: 'Nomor telepon',
                value: _profileValue(profilePhone),
                icon: Icons.phone_outlined,
              ),
              _ProfileInfoRow(
                label: 'Alamat',
                value: _profileValue(profileAddress),
                icon: Icons.location_on_outlined,
              ),
              const SizedBox(height: 5),
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: onEditProfile,
                  icon: const Icon(Icons.edit_rounded, size: 14),
                  label: Text(
                    'Ubah informasi',
                    style: dashboardTextStyle(
                      color: DashboardColors.mistBlue,
                      size: 9,
                      weight: FontWeight.w800,
                    ),
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const DashboardSectionTitle('Kepesertaan BPJS'),
        const SizedBox(height: 9),
        GlassSurface(
          padding: 14,
          child: Row(
            children: [
              Container(
                width: 48,
                height: 48,
                decoration: BoxDecoration(
                  color: const Color(0xFFE3F3FB),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: const Icon(
                  Icons.health_and_safety_rounded,
                  color: DashboardColors.mistBlue,
                  size: 25,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'BPJS Kesehatan',
                      style: dashboardTextStyle(
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'Nomor peserta: •••• •••• 1280',
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 8,
                      ),
                    ),
                  ],
                ),
              ),
              const DashboardSmallStatusPill('Aktif'),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const DashboardSectionTitle('Pengaturan'),
        const SizedBox(height: 9),
        GlassSurface(
          padding: 6,
          child: Column(
            children: [
              SwitchListTile.adaptive(
                value: notificationsEnabled,
                onChanged: onNotificationsEnabledChanged,
                activeThumbColor: DashboardColors.iceBlue,
                contentPadding: const EdgeInsets.symmetric(horizontal: 9),
                secondary: const Icon(
                  Icons.notifications_active_outlined,
                  color: DashboardColors.mistBlue,
                  size: 20,
                ),
                title: Text(
                  'Notifikasi aplikasi',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                subtitle: Text(
                  'Informasi dan pembaruan rujukan',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ),
              Divider(
                height: 1,
                color: DashboardColors.mistBlue.withValues(alpha: 0.10),
              ),
              SwitchListTile.adaptive(
                value: reminderEnabled,
                onChanged: onReminderEnabledChanged,
                activeThumbColor: DashboardColors.iceBlue,
                contentPadding: const EdgeInsets.symmetric(horizontal: 9),
                secondary: const Icon(
                  Icons.alarm_on_outlined,
                  color: DashboardColors.mistBlue,
                  size: 20,
                ),
                title: Text(
                  'Pengingat jadwal',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                subtitle: Text(
                  'Pengingat sebelum kunjungan',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ),
              Divider(
                height: 1,
                color: DashboardColors.mistBlue.withValues(alpha: 0.10),
              ),
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 9),
                leading: const Icon(
                  Icons.support_agent_rounded,
                  color: DashboardColors.mistBlue,
                  size: 20,
                ),
                title: Text(
                  'Pusat bantuan',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                trailing: const Icon(
                  Icons.chevron_right_rounded,
                  color: DashboardColors.secondaryText,
                ),
                onTap: () => onMessage('Pusat bantuan akan segera tersedia.'),
              ),
              Divider(
                height: 1,
                color: DashboardColors.mistBlue.withValues(alpha: 0.10),
              ),
              ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 9),
                leading: const Icon(
                  Icons.privacy_tip_outlined,
                  color: DashboardColors.mistBlue,
                  size: 20,
                ),
                title: Text(
                  'Kebijakan privasi',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                trailing: const Icon(
                  Icons.chevron_right_rounded,
                  color: DashboardColors.secondaryText,
                ),
                onTap: () => onMessage(
                  'Informasi kebijakan privasi akan ditampilkan di sini.',
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 18),
        SizedBox(
          width: double.infinity,
          child: OutlinedButton.icon(
            onPressed: onConfirmLogout,
            icon: const Icon(Icons.logout_rounded, size: 17),
            label: Text(
              'Keluar dari Akun',
              style: dashboardTextStyle(
                color: const Color(0xFFBC5555),
                size: 10,
                weight: FontWeight.w800,
              ),
            ),
            style: OutlinedButton.styleFrom(
              foregroundColor: const Color(0xFFBC5555),
              side: BorderSide(
                color: const Color(0xFFBC5555).withValues(alpha: 0.25),
              ),
              padding: const EdgeInsets.symmetric(vertical: 13),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(14),
              ),
            ),
          ),
        ),
        const SizedBox(height: 12),
        Center(
          child: Text(
            'RujukKu • Versi 1.0.0',
            style: dashboardTextStyle(
              color: DashboardColors.secondaryText,
              size: 8,
            ),
          ),
        ),
      ],
    );
  }
}

class _ProfileInfoRow extends StatelessWidget {
  const _ProfileInfoRow({
    required this.label,
    required this.value,
    required this.icon,
  });

  final String label;
  final String value;
  final IconData icon;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 7),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.center,
        children: [
          SizedBox(
            width: 22,
            child: Icon(icon, color: DashboardColors.mistBlue, size: 16),
          ),
          const SizedBox(width: 8),
          SizedBox(
            width: 112,
            child: Text(
              label,
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 9,
              ),
            ),
          ),
          Expanded(
            child: Text(
              value,
              style: dashboardTextStyle(
                color: DashboardColors.darkBlue,
                size: 9,
                weight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Dialog edit profil pasien yang terhubung ke backend Laravel.
Future<void> showEditProfileDialog({
  required BuildContext context,
  required String initialName,
  required String initialBirthDate,
  required String initialGender,
  required String initialPhone,
  required String initialAddress,
  required Future<void> Function({
    required String name,
    required String dateOfBirth,
    required String gender,
    required String phone,
    required String address,
  }) onSave,
  required ValueChanged<String> onError,
}) async {
  final nameController = TextEditingController(text: initialName);
  final birthController = TextEditingController(text: initialBirthDate);
  final phoneController = TextEditingController(text: initialPhone);
  final addressController = TextEditingController(text: initialAddress);

  final formKey = GlobalKey<FormState>();
  var selectedGender = initialGender;
  var isSaving = false;

  try {
    await showDialog<void>(
      context: context,
      builder: (dialogContext) => StatefulBuilder(
        builder: (dialogContext, setDialogState) => AlertDialog(
          backgroundColor: const Color(0xFFF5FBFE),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(22),
          ),
          title: Text(
            'Edit Profil',
            style: GoogleFonts.epilogue(
              color: DashboardColors.darkBlue,
              fontSize: 17,
              fontWeight: FontWeight.w800,
            ),
          ),
          content: SizedBox(
            width: 420,
            child: SingleChildScrollView(
              child: Form(
                key: formKey,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    _ProfileTextField(
                      controller: nameController,
                      label: 'Nama lengkap',
                      icon: Icons.person_outline_rounded,
                      validator: (value) =>
                          value == null || value.trim().isEmpty
                          ? 'Nama lengkap wajib diisi.'
                          : null,
                    ),
                    const SizedBox(height: 11),
                    _ProfileTextField(
                      controller: birthController,
                      label: 'Tanggal lahir',
                      hint: 'Contoh: 01-11-2005',
                      icon: Icons.cake_outlined,
                    ),
                    const SizedBox(height: 11),
                    DropdownButtonFormField<String>(
                      initialValue: selectedGender.isEmpty
                          ? null
                          : selectedGender,
                      decoration: _profileInputDecoration(
                        'Jenis kelamin',
                        Icons.wc_rounded,
                      ),
                      items: const [
                        DropdownMenuItem(
                          value: 'Laki-laki',
                          child: Text('Laki-laki'),
                        ),
                        DropdownMenuItem(
                          value: 'Perempuan',
                          child: Text('Perempuan'),
                        ),
                      ],
                      onChanged: (value) {
                        setDialogState(() {
                          selectedGender = value ?? '';
                        });
                      },
                    ),
                    const SizedBox(height: 11),
                    _ProfileTextField(
                      controller: phoneController,
                      label: 'Nomor telepon',
                      icon: Icons.phone_outlined,
                      keyboardType: TextInputType.phone,
                    ),
                    const SizedBox(height: 11),
                    _ProfileTextField(
                      controller: addressController,
                      label: 'Alamat',
                      icon: Icons.location_on_outlined,
                      maxLines: 2,
                    ),
                  ],
                ),
              ),
            ),
          ),
          actionsPadding: const EdgeInsets.fromLTRB(18, 0, 18, 16),
          actions: [
            TextButton(
              onPressed: isSaving ? null : () => Navigator.pop(dialogContext),
              child: Text(
                'Batal',
                style: dashboardTextStyle(color: DashboardColors.secondaryText),
              ),
            ),
            ElevatedButton(
              onPressed: isSaving
                  ? null
                  : () async {
                      if (!formKey.currentState!.validate()) return;

                      setDialogState(() {
                        isSaving = true;
                      });

                      try {
                        await onSave(
                          name: nameController.text.trim(),
                          dateOfBirth: birthController.text.trim(),
                          gender: selectedGender,
                          phone: phoneController.text.trim(),
                          address: addressController.text.trim(),
                        );

                        if (dialogContext.mounted) {
                          Navigator.pop(dialogContext);
                        }
                      } catch (error) {
                        if (dialogContext.mounted) {
                          setDialogState(() {
                            isSaving = false;
                          });
                        }
                        onError('Gagal menyimpan profil: $error');
                      }
                    },
              style: ElevatedButton.styleFrom(
                backgroundColor: DashboardColors.mistBlue,
                foregroundColor: Colors.white,
                elevation: 0,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
              child: isSaving
                  ? const SizedBox(
                      width: 17,
                      height: 17,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : Text(
                      'Simpan Perubahan',
                      style: dashboardTextStyle(
                        color: Colors.white,
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
            ),
          ],
        ),
      ),
    );
  } finally {
    nameController.dispose();
    birthController.dispose();
    phoneController.dispose();
    addressController.dispose();
  }
}

InputDecoration _profileInputDecoration(
  String label,
  IconData icon, {
  String? hint,
}) {
  return InputDecoration(
    labelText: label,
    hintText: hint,
    prefixIcon: Icon(icon, color: DashboardColors.mistBlue, size: 18),
    labelStyle: dashboardTextStyle(
      color: DashboardColors.secondaryText,
      size: 10,
    ),
    hintStyle: dashboardTextStyle(
      color: DashboardColors.secondaryText,
      size: 9,
    ),
    filled: true,
    fillColor: Colors.white.withValues(alpha: 0.62),
    contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
    enabledBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(13),
      borderSide: BorderSide(color: Colors.white.withValues(alpha: 0.95)),
    ),
    focusedBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(13),
      borderSide: const BorderSide(color: DashboardColors.iceBlue, width: 1.3),
    ),
    errorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(13),
      borderSide: const BorderSide(color: Color(0xFFD97878)),
    ),
    focusedErrorBorder: OutlineInputBorder(
      borderRadius: BorderRadius.circular(13),
      borderSide: const BorderSide(color: Color(0xFFD97878)),
    ),
  );
}

class _ProfileTextField extends StatelessWidget {
  const _ProfileTextField({
    required this.controller,
    required this.label,
    required this.icon,
    this.hint,
    this.keyboardType,
    this.maxLines = 1,
    this.validator,
  });

  final TextEditingController controller;
  final String label;
  final IconData icon;
  final String? hint;
  final TextInputType? keyboardType;
  final int maxLines;
  final String? Function(String?)? validator;

  @override
  Widget build(BuildContext context) {
    return TextFormField(
      controller: controller,
      keyboardType: keyboardType,
      maxLines: maxLines,
      validator: validator,
      style: dashboardTextStyle(size: 10, weight: FontWeight.w700),
      decoration: _profileInputDecoration(label, icon, hint: hint),
    );
  }
}
