import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Kartu penanda lokasi pengguna saat mencari fasilitas kesehatan.
class LocationBar extends StatelessWidget {
  const LocationBar({
    super.key,
    required this.onChangeTap,
    this.locationLabel = 'Surabaya, Jawa Timur',
  });

  final VoidCallback onChangeTap;
  final String locationLabel;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      child: Row(
        children: [
          const DashboardIconBox(icon: Icons.location_on_rounded),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const DashboardEyebrow('LOKASI ANDA'),
                const SizedBox(height: 4),
                Text(
                  locationLabel,
                  style: dashboardTextStyle(size: 13, weight: FontWeight.w800),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: onChangeTap,
            child: Text(
              'Ubah',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 11,
                weight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
