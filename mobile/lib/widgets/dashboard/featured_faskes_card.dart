import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';
import '../common/whatsapp_logo_painter.dart';

/// Kartu rekomendasi rujukan utama (RSUP Dr. Soetomo) beserta informasi bed & dokter.
class FeaturedFaskesCard extends StatelessWidget {
  const FeaturedFaskesCard({
    super.key,
    required this.onTap,
    required this.onMessage,
  });

  final VoidCallback onTap;
  final ValueChanged<String> onMessage;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: GlassSurface(
        padding: 15,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Wrap(
              spacing: 7,
              runSpacing: 7,
              children: [
                DashboardBadge(
                  text: 'Faskes Rujukan Lanjut • Tipe A',
                  background: Color(0xFF3DC0D6),
                  foreground: Colors.white,
                  icon: Icons.verified_user_rounded,
                ),
                DashboardBadge(
                  text: 'BPJS Care Center',
                  background: Color(0xFFE3F3FB),
                  foreground: DashboardColors.mistBlue,
                ),
              ],
            ),
            const SizedBox(height: 12),
            Text(
              'RSUP Dr. Soetomo',
              style: GoogleFonts.epilogue(
                color: DashboardColors.mistBlue,
                fontSize: 19,
                fontWeight: FontWeight.w800,
              ),
            ),
            Text(
              'Jl. Mayjen Prof. Dr. Moestopo, Surabaya',
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 10,
              ),
            ),
            const SizedBox(height: 9),
            const DashboardInlineInfo(
              icon: Icons.access_time_rounded,
              text: 'UGD 24 Jam',
            ),
            const SizedBox(height: 13),
            const DashboardSoftInfoStrip(
              leading: Icon(
                Icons.circle,
                color: Color(0xFF37B8C9),
                size: 11,
              ),
              title: 'Menerima Rujukan Aktif',
              trailing: 'Kuota BPJS Tersedia',
            ),
            const SizedBox(height: 16),
            const FacilityBedSimulationSection(),
            const SizedBox(height: 16),
            const FacilityDestinationInformationCard(),
            const SizedBox(height: 18),
            FacilityDutyDoctorSection(onMessage: onMessage),
            const SizedBox(height: 8),
            Align(
              alignment: Alignment.centerRight,
              child: Text(
                'Ketuk untuk melihat detail fasilitas',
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
    );
  }
}

class FacilityBedSimulationSection extends StatelessWidget {
  const FacilityBedSimulationSection({super.key});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          children: [
            const Icon(
              Icons.bed_outlined,
              color: DashboardColors.mistBlue,
              size: 16,
            ),
            const SizedBox(width: 6),
            Expanded(
              child: Text(
                'Ketersediaan Tempat Tidur',
                style: dashboardTextStyle(
                  color: DashboardColors.mistBlue,
                  size: 11,
                  weight: FontWeight.w800,
                ),
              ),
            ),
            Text(
              'Data simulasi',
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        const Row(
          children: [
            Expanded(
              child: FacilityBedCard(
                title: 'ICU',
                number: '4',
                status: 'Kritis',
                critical: true,
              ),
            ),
            SizedBox(width: 7),
            Expanded(
              child: FacilityBedCard(
                title: 'Kelas 1',
                number: '18',
                status: 'Tersedia',
              ),
            ),
            SizedBox(width: 7),
            Expanded(
              child: FacilityBedCard(
                title: 'Kelas 2',
                number: '26',
                status: 'Tersedia',
              ),
            ),
          ],
        ),
      ],
    );
  }
}

class FacilityBedCard extends StatelessWidget {
  const FacilityBedCard({
    super.key,
    required this.title,
    required this.number,
    required this.status,
    this.critical = false,
  });

  final String title;
  final String number;
  final String status;
  final bool critical;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 12,
      radius: 20,
      opacity: 0.34,
      child: Column(
        children: [
          Text(
            title,
            style: dashboardTextStyle(
              color: DashboardColors.secondaryText,
              size: 9,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            number,
            style: GoogleFonts.epilogue(
              color: DashboardColors.mistBlue,
              fontSize: 19,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 3),
          Text(
            status,
            style: dashboardTextStyle(
              color: critical
                  ? const Color(0xFFE14E52)
                  : DashboardColors.mistBlue,
              size: 8,
              weight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}

class FacilityDestinationInformationCard extends StatelessWidget {
  const FacilityDestinationInformationCard({super.key});

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 12,
      radius: 15,
      opacity: 0.34,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.medical_information_outlined,
                color: DashboardColors.mistBlue,
                size: 17,
              ),
              const SizedBox(width: 7),
              Text(
                'Informasi Tujuan Rujukan',
                style: dashboardTextStyle(
                  color: DashboardColors.mistBlue,
                  size: 11,
                  weight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          const DashboardInfoRow(
            label: 'Poli tujuan',
            value: 'Poli Penyakit Dalam',
            icon: Icons.local_hospital_outlined,
          ),
          const DashboardInfoRow(
            label: 'Gedung / Lantai',
            value: 'Gedung Rawat Jalan • Lantai 2',
            icon: Icons.apartment_rounded,
          ),
          const DashboardInfoRow(
            label: 'Ruang pelayanan',
            value: 'Ruang Poli Penyakit Dalam',
            icon: Icons.meeting_room_outlined,
          ),
          const DashboardInfoRow(
            label: 'Loket pendaftaran',
            value: 'Loket Rawat Jalan',
            icon: Icons.confirmation_number_outlined,
          ),
        ],
      ),
    );
  }
}

class FacilityDutyDoctorSection extends StatelessWidget {
  const FacilityDutyDoctorSection({super.key, required this.onMessage});

  final ValueChanged<String> onMessage;

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Container(height: 1, color: Colors.white.withValues(alpha: 0.9)),
        const SizedBox(height: 16),
        Row(
          children: [
            const Icon(
              Icons.medical_services_outlined,
              color: DashboardColors.mistBlue,
              size: 18,
            ),
            const SizedBox(width: 8),
            Text(
              'Dokter Jaga Hari Ini',
              style: GoogleFonts.epilogue(
                color: DashboardColors.darkBlue,
                fontSize: 15,
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        const Align(
          alignment: Alignment.centerLeft,
          child: DashboardSoftTag('Penyakit Dalam'),
        ),
        const SizedBox(height: 11),
        GlassSurface(
          padding: 11,
          radius: 19,
          opacity: 0.34,
          child: Row(
            children: [
              const CircleAvatar(
                radius: 24,
                backgroundColor: Color(0xFFD7EDF6),
                child: Icon(
                  Icons.person_rounded,
                  color: DashboardColors.mistBlue,
                  size: 30,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const DashboardBadge(
                      text: 'Dokter Jaga Hari Ini',
                      background: Color(0xFF36B9D0),
                      foreground: Colors.white,
                    ),
                    const SizedBox(height: 5),
                    Text(
                      'dr. Hendra Pratama, Sp.PD',
                      style: dashboardTextStyle(
                        color: DashboardColors.mistBlue,
                        size: 11,
                        weight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      'Poli Penyakit Dalam (08:00 - 13:00 WIB)',
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 13),
        SizedBox(
          width: double.infinity,
          height: 45,
          child: ElevatedButton.icon(
            onPressed: () =>
                onMessage('WhatsApp fasilitas belum dihubungkan.'),
            icon: const CustomPaint(
              size: Size(21, 21),
              painter: WhatsAppLogoPainter(),
            ),
            label: Text(
              'Hubungi WhatsApp Faskes',
              style: dashboardTextStyle(
                color: Colors.white,
                size: 11,
                weight: FontWeight.w800,
              ),
            ),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF25D366),
              foregroundColor: Colors.white,
              elevation: 1,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(30),
              ),
            ),
          ),
        ),
        const SizedBox(height: 9),
        Row(
          children: [
            Expanded(
              child: DashboardActionButton(
                icon: Icons.emergency_rounded,
                label: 'Panggil Ambulans',
                background: const Color(0xFFFFE0DE),
                foreground: const Color(0xFFB92E35),
                onTap: () => onMessage('Untuk kondisi darurat, hubungi 119.'),
              ),
            ),
            const SizedBox(width: 8),
            Expanded(
              child: DashboardActionButton(
                icon: Icons.directions_rounded,
                label: 'Petunjuk Arah',
                background: const Color(0xFFE7F5FC),
                foreground: DashboardColors.mistBlue,
                onTap: () => onMessage(
                  'Petunjuk arah akan diintegrasikan dengan Maps.',
                ),
              ),
            ),
          ],
        ),
      ],
    );
  }
}
