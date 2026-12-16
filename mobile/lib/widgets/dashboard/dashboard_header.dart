import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Header atas dashboard dengan brand RujukKu serta tombol notifikasi & akun.
class DashboardHeader extends StatelessWidget {
  const DashboardHeader({
    super.key,
    required this.hasUnreadNotifications,
    required this.onNotificationsTap,
    required this.onProfileTap,
  });

  final bool hasUnreadNotifications;
  final VoidCallback onNotificationsTap;
  final VoidCallback onProfileTap;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              RichText(
                text: TextSpan(
                  children: [
                    TextSpan(
                      text: 'Rujuk',
                      style: GoogleFonts.epilogue(
                        color: DashboardColors.mistBlue,
                        fontSize: 25,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    TextSpan(
                      text: 'Ku',
                      style: GoogleFonts.epilogue(
                        color: DashboardColors.iceBlue,
                        fontSize: 25,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
              ),
              Text(
                'Layanan Rujukan Kesehatan',
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 11,
                ),
              ),
            ],
          ),
        ),
        _HeaderIcon(
          icon: Icons.notifications_none_rounded,
          showDot: hasUnreadNotifications,
          onTap: onNotificationsTap,
        ),
        const SizedBox(width: 10),
        _HeaderIcon(
          icon: Icons.person_outline_rounded,
          onTap: onProfileTap,
        ),
      ],
    );
  }
}

class _HeaderIcon extends StatelessWidget {
  const _HeaderIcon({
    required this.icon,
    this.showDot = false,
    required this.onTap,
  });

  final IconData icon;
  final bool showDot;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(15),
      child: Stack(
        children: [
          GlassIconButton(
            radius: 15,
            child: SizedBox(
              width: 43,
              height: 43,
              child: Icon(icon, color: DashboardColors.mistBlue),
            ),
          ),
          if (showDot)
            Positioned(
              right: 8,
              top: 8,
              child: Container(
                width: 7,
                height: 7,
                decoration: const BoxDecoration(
                  color: Colors.redAccent,
                  shape: BoxShape.circle,
                ),
              ),
            ),
        ],
      ),
    );
  }
}
