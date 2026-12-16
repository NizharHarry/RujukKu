import 'dart:ui';

import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Kolom pencarian fasilitas kesehatan bergaya glassmorphism.
class FaskesSearchBar extends StatelessWidget {
  const FaskesSearchBar({
    super.key,
    required this.controller,
    required this.onChanged,
  });

  final TextEditingController controller;
  final ValueChanged<String> onChanged;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(16),
      child: BackdropFilter(
        filter: ImageFilter.blur(sigmaX: 16, sigmaY: 16),
        child: Container(
          height: 52,
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.48),
            borderRadius: BorderRadius.circular(16),
            border: Border.all(
              color: Colors.white.withValues(alpha: 0.88),
              width: 1.2,
            ),
          ),
          child: TextField(
            controller: controller,
            onChanged: onChanged,
            style: dashboardTextStyle(size: 12),
            decoration: InputDecoration(
              hintText: 'Cari rumah sakit, puskesmas, atau klinik...',
              hintStyle: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 11,
              ),
              prefixIcon: const Icon(
                Icons.search_rounded,
                color: DashboardColors.mistBlue,
              ),
              border: InputBorder.none,
              contentPadding: const EdgeInsets.symmetric(vertical: 15),
            ),
          ),
        ),
      ),
    );
  }
}
