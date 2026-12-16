import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Kartu item fasilitas kesehatan terdekat pada tab Faskes.
class NearbyFaskesCard extends StatelessWidget {
  const NearbyFaskesCard({
    super.key,
    required this.facility,
    required this.onTap,
  });

  final Map<String, dynamic> facility;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final facilityName = facility['name']?.toString() ?? 'Fasilitas Kesehatan';
    final facilityAddress =
        facility['address']?.toString() ?? 'Alamat belum tersedia';
    final databaseServiceSummary =
        facility['databaseServiceSummary']?.toString();
    final facilityService = databaseServiceSummary?.trim().isNotEmpty == true
        ? databaseServiceSummary!
        : (facility['service']?.toString() ??
              'Informasi layanan belum tersedia.');

    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: GestureDetector(
        onTap: onTap,
        child: GlassSurface(
          padding: 14,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Wrap(
                spacing: 6,
                runSpacing: 5,
                children: [
                  DashboardSoftTag(
                    facility['type']?.toString() ?? 'Fasilitas Kesehatan',
                  ),
                  if (facility['isDatabaseFacility'] == true)
                    const DashboardSoftTag('Terdaftar di RujukKu'),
                  if (facility['open24Hours'] == true)
                    DashboardSoftTag(
                      facility['category'] == 'Puskesmas'
                          ? 'UGD & Rawat Inap 24 Jam'
                          : 'Buka 24 Jam',
                    ),
                  if (facility['bpjs'] == true)
                    const DashboardSoftTag('BPJS Aktif'),
                ],
              ),
              const SizedBox(height: 9),
              Text(
                facilityName,
                style: GoogleFonts.epilogue(
                  color: DashboardColors.mistBlue,
                  fontSize: 13,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 3),
              Text(
                facilityAddress,
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 9,
                ),
              ),
              if (facility['phone'] != null &&
                  facility['phone'].toString().trim().isNotEmpty) ...[
                const SizedBox(height: 4),
                Text(
                  'Telepon: ${facility['phone']}',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 9,
                  ),
                ),
              ],
              const SizedBox(height: 11),
              DashboardSoftInfoStrip(
                leading: const Icon(
                  Icons.bed_rounded,
                  color: DashboardColors.mistBlue,
                  size: 15,
                ),
                title:
                    facility['beds']?.toString() ??
                    'Informasi tempat tidur belum tersedia',
                trailing: 'Antrean: ${facility['queue'] ?? 'Belum tersedia'}',
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  const Icon(
                    Icons.medical_information_outlined,
                    color: Color(0xFF38A9B8),
                    size: 14,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      facilityService,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Icon(
                    Icons.arrow_forward_ios_rounded,
                    color: DashboardColors.mistBlue.withValues(alpha: 0.75),
                    size: 14,
                  ),
                ],
              ),
              const SizedBox(height: 6),
              Align(
                alignment: Alignment.centerRight,
                child: Text(
                  'Lihat detail fasilitas',
                  style: dashboardTextStyle(
                    color: DashboardColors.mistBlue,
                    size: 9,
                    weight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class FilterSummaryCard extends StatelessWidget {
  const FilterSummaryCard({
    super.key,
    required this.title,
    required this.description,
    required this.icon,
    required this.resultCount,
  });

  final String title;
  final String description;
  final IconData icon;
  final int resultCount;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 15,
      radius: 20,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Container(
            width: 44,
            height: 44,
            decoration: BoxDecoration(
              color: DashboardColors.iceBlue.withValues(alpha: 0.17),
              borderRadius: BorderRadius.circular(14),
            ),
            child: Icon(icon, color: DashboardColors.mistBlue, size: 23),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const DashboardEyebrow('HASIL PENYARINGAN'),
                const SizedBox(height: 4),
                Text(
                  title,
                  style: GoogleFonts.epilogue(
                    color: DashboardColors.mistBlue,
                    fontSize: 14,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 5),
                Text(
                  description,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 9,
                    weight: FontWeight.w600,
                  ),
                ),
              ],
            ),
          ),
          const SizedBox(width: 8),
          Container(
            padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
            decoration: BoxDecoration(
              color: const Color(0xFFE5F4FB),
              borderRadius: BorderRadius.circular(13),
            ),
            child: Column(
              children: [
                Text(
                  resultCount.toString(),
                  style: GoogleFonts.epilogue(
                    color: DashboardColors.mistBlue,
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                Text(
                  'Faskes',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                    weight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class EmptyFilterResultCard extends StatelessWidget {
  const EmptyFilterResultCard({super.key, required this.onResetSearch});

  final VoidCallback onResetSearch;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 22,
      radius: 20,
      child: Column(
        children: [
          Container(
            width: 54,
            height: 54,
            decoration: BoxDecoration(
              color: DashboardColors.iceBlue.withValues(alpha: 0.16),
              shape: BoxShape.circle,
            ),
            child: const Icon(
              Icons.search_off_rounded,
              color: DashboardColors.mistBlue,
              size: 26,
            ),
          ),
          const SizedBox(height: 12),
          Text(
            'Fasilitas tidak ditemukan',
            style: GoogleFonts.epilogue(
              color: DashboardColors.darkBlue,
              fontSize: 13,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 5),
          Text(
            'Coba ubah kata pencarian atau pilih filter lainnya.',
            textAlign: TextAlign.center,
            style: dashboardTextStyle(
              color: DashboardColors.secondaryText,
              size: 9,
            ),
          ),
          const SizedBox(height: 12),
          TextButton.icon(
            onPressed: onResetSearch,
            icon: const Icon(Icons.refresh_rounded, size: 15),
            label: Text(
              'Reset pencarian',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 10,
                weight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
  }
}
