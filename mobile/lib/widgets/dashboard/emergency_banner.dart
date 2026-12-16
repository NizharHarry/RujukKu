import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Banner ajakan layanan gawat darurat 119.
class EmergencyBanner extends StatelessWidget {
  const EmergencyBanner({super.key, required this.onEmergencyTap});

  final VoidCallback onEmergencyTap;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 14,
      radius: 22,
      opacity: 0.43,
      child: Row(
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: DashboardColors.iceBlue.withValues(alpha: 0.24),
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.medical_services_rounded,
              color: DashboardColors.mistBlue,
              size: 23,
            ),
          ),
          const SizedBox(width: 11),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Butuh Triage Darurat?',
                  style: GoogleFonts.epilogue(
                    color: DashboardColors.darkBlue,
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                Text(
                  'Konsultasi langsung ke IGD RS rujukan terdekat',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 9,
                  ),
                ),
              ],
            ),
          ),
          ElevatedButton(
            onPressed: onEmergencyTap,
            style: ElevatedButton.styleFrom(
              backgroundColor: Colors.white.withValues(alpha: 0.88),
              foregroundColor: DashboardColors.mistBlue,
              elevation: 0,
              padding: const EdgeInsets.symmetric(horizontal: 13, vertical: 10),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(25),
              ),
            ),
            child: Text(
              '119 Call',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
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
