import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../../utils/portal_formatters.dart';
import '../../../widgets/common/dashboard_primitives.dart';
import '../../../widgets/dashboard/dashboard_header.dart';
import '../../../widgets/dashboard/emergency_banner.dart';

/// Tab 3 (Rujukan): daftar rujukan pasien dan dialog rincian riwayat status.
class ReferralsTab extends StatelessWidget {
  const ReferralsTab({
    super.key,
    required this.referralsLoading,
    required this.referralsError,
    required this.patientReferrals,
    required this.hasUnreadNotifications,
    required this.onNotificationsTap,
    required this.onProfileTap,
    required this.onReloadReferrals,
    required this.onOpenReferralDetail,
    required this.onEmergencyTap,
  });

  final bool referralsLoading;
  final String? referralsError;
  final List<Map<String, dynamic>> patientReferrals;
  final bool hasUnreadNotifications;
  final VoidCallback onNotificationsTap;
  final VoidCallback onProfileTap;
  final VoidCallback onReloadReferrals;
  final ValueChanged<int> onOpenReferralDetail;
  final VoidCallback onEmergencyTap;

  @override
  Widget build(BuildContext context) {
    return DashboardScrollPage(
      children: [
        DashboardHeader(
          hasUnreadNotifications: hasUnreadNotifications,
          onNotificationsTap: onNotificationsTap,
          onProfileTap: onProfileTap,
        ),
        const SizedBox(height: 20),
        const DashboardPageIntro(
          title: 'Rujukan Saya',
          subtitle: 'Pantau status dan perjalanan rujukan kesehatan Anda.',
          icon: Icons.confirmation_number_rounded,
        ),
        Row(
          children: [
            const Expanded(child: DashboardSectionTitle('Daftar Rujukan')),
            IconButton(
              tooltip: 'Muat ulang rujukan',
              onPressed: referralsLoading ? null : onReloadReferrals,
              icon: const Icon(
                Icons.refresh_rounded,
                color: DashboardColors.mistBlue,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        if (referralsLoading)
          const GlassSurface(
            padding: 22,
            child: Center(
              child: CircularProgressIndicator(color: DashboardColors.iceBlue),
            ),
          )
        else if (referralsError != null)
          GlassSurface(
            padding: 16,
            child: Column(
              children: [
                const Icon(
                  Icons.cloud_off_rounded,
                  color: DashboardColors.secondaryText,
                ),
                const SizedBox(height: 8),
                Text(
                  'Rujukan belum dapat dimuat.',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                const SizedBox(height: 5),
                Text(
                  referralsError!,
                  textAlign: TextAlign.center,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
                TextButton.icon(
                  onPressed: onReloadReferrals,
                  icon: const Icon(Icons.refresh_rounded, size: 15),
                  label: const Text('Coba lagi'),
                ),
              ],
            ),
          )
        else if (patientReferrals.isEmpty)
          GlassSurface(
            padding: 20,
            child: Column(
              children: [
                const Icon(
                  Icons.assignment_outlined,
                  color: DashboardColors.secondaryText,
                  size: 30,
                ),
                const SizedBox(height: 9),
                Text(
                  'Belum ada data rujukan',
                  style: dashboardTextStyle(size: 11, weight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  'Rujukan yang diterbitkan oleh fasilitas kesehatan akan muncul di sini.',
                  textAlign: TextAlign.center,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ],
            ),
          )
        else
          for (final referral in patientReferrals) ...[
            _PatientReferralCard(
              referral: referral,
              onOpenDetail: () {
                final id = int.tryParse(referral['id']?.toString() ?? '');
                if (id != null) onOpenReferralDetail(id);
              },
            ),
            const SizedBox(height: 10),
          ],
        const SizedBox(height: 14),
        EmergencyBanner(onEmergencyTap: onEmergencyTap),
      ],
    );
  }
}

class _PatientReferralCard extends StatelessWidget {
  const _PatientReferralCard({
    required this.referral,
    required this.onOpenDetail,
  });

  final Map<String, dynamic> referral;
  final VoidCallback onOpenDetail;

  @override
  Widget build(BuildContext context) {
    final destination = referral['destination_facility'] is Map
        ? Map<String, dynamic>.from(referral['destination_facility'] as Map)
        : <String, dynamic>{};
    final service = referral['healthcare_service'] is Map
        ? Map<String, dynamic>.from(referral['healthcare_service'] as Map)
        : <String, dynamic>{};
    final status = referral['status']?.toString() ?? 'pending';
    final isActive = <String>{
      'accepted',
      'scheduled',
      'completed',
    }.contains(status);
    final schedule = referral['scheduled_at'];
    final code = referral['code']?.toString() ?? 'Kode belum tersedia';
    final specialty = service['name']?.toString().isNotEmpty == true
        ? service['name'].toString()
        : (referral['specialty']?.toString() ?? 'Layanan belum ditentukan');

    return GlassSurface(
      padding: 15,
      radius: 19,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const DashboardBadge(
                text: 'RUJUKAN',
                background: Color(0xFF35BFD1),
                foreground: Colors.white,
                icon: Icons.verified_rounded,
              ),
              const Spacer(),
              DashboardSmallStatusPill(
                PortalFormatters.referralStatusLabel(status),
                active: isActive,
              ),
            ],
          ),
          const SizedBox(height: 12),
          Text(
            destination['name']?.toString() ??
                'Fasilitas tujuan belum tersedia',
            style: GoogleFonts.epilogue(
              color: DashboardColors.mistBlue,
              fontSize: 16,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            specialty,
            style: dashboardTextStyle(
              color: DashboardColors.secondaryText,
              size: 9,
            ),
          ),
          const SizedBox(height: 10),
          DashboardInfoRow(
            label: 'Kode rujukan',
            value: code,
            icon: Icons.tag_rounded,
          ),
          DashboardInfoRow(
            label: 'Tanggal dibuat',
            value: PortalFormatters.formatPortalDate(referral['created_at']),
            icon: Icons.calendar_today_rounded,
          ),
          DashboardInfoRow(
            label: 'Jadwal kunjungan',
            value: schedule == null
                ? 'Belum ditentukan'
                : PortalFormatters.formatPortalDate(
                    schedule,
                    includeTime: true,
                  ),
            icon: Icons.event_available_rounded,
          ),
          const SizedBox(height: 8),
          SizedBox(
            width: double.infinity,
            child: OutlinedButton.icon(
              onPressed: onOpenDetail,
              icon: const Icon(Icons.receipt_long_outlined, size: 16),
              label: Text(
                'Lihat Detail Rujukan',
                style: dashboardTextStyle(
                  color: DashboardColors.mistBlue,
                  size: 9,
                  weight: FontWeight.w800,
                ),
              ),
              style: OutlinedButton.styleFrom(
                foregroundColor: DashboardColors.mistBlue,
                side: BorderSide(
                  color: DashboardColors.mistBlue.withValues(alpha: 0.25),
                ),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                padding: const EdgeInsets.symmetric(vertical: 11),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

/// Dialog rincian rujukan beserta timeline perubahan status dan dokumen terkait.
Future<void> showPatientReferralDetailDialog({
  required BuildContext context,
  required Future<Map<String, dynamic>> detailFuture,
}) {
  return showDialog<void>(
    context: context,
    builder: (dialogContext) => FutureBuilder<Map<String, dynamic>>(
      future: detailFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState != ConnectionState.done) {
          return const AlertDialog(
            content: SizedBox(
              height: 72,
              child: Center(
                child: CircularProgressIndicator(
                  color: DashboardColors.iceBlue,
                ),
              ),
            ),
          );
        }

        if (snapshot.hasError || !snapshot.hasData) {
          return AlertDialog(
            title: const Text('Detail rujukan'),
            content: Text(
              snapshot.error?.toString() ?? 'Detail rujukan tidak tersedia.',
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext),
                child: const Text('Tutup'),
              ),
            ],
          );
        }

        final detail = snapshot.data!;
        final source = detail['referring_facility'] is Map
            ? Map<String, dynamic>.from(detail['referring_facility'] as Map)
            : <String, dynamic>{};
        final destination = detail['destination_facility'] is Map
            ? Map<String, dynamic>.from(detail['destination_facility'] as Map)
            : <String, dynamic>{};
        final service = detail['healthcare_service'] is Map
            ? Map<String, dynamic>.from(detail['healthcare_service'] as Map)
            : <String, dynamic>{};
        final histories = detail['status_histories'] is List
            ? (detail['status_histories'] as List)
                  .whereType<Map>()
                  .map((item) => Map<String, dynamic>.from(item))
                  .toList()
            : <Map<String, dynamic>>[];
        final documents = detail['documents'] is List
            ? (detail['documents'] as List)
                  .whereType<Map>()
                  .map((item) => Map<String, dynamic>.from(item))
                  .toList()
            : <Map<String, dynamic>>[];

        return AlertDialog(
          title: Text(
            'Detail Rujukan',
            style: dashboardTextStyle(
              color: DashboardColors.darkBlue,
              size: 14,
              weight: FontWeight.w800,
            ),
          ),
          content: SizedBox(
            width: 440,
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                mainAxisSize: MainAxisSize.min,
                children: [
                  DashboardInfoRow(
                    label: 'Kode rujukan',
                    value: detail['code']?.toString() ?? '-',
                    icon: Icons.tag_rounded,
                  ),
                  DashboardInfoRow(
                    label: 'Status',
                    value: PortalFormatters.referralStatusLabel(
                      detail['status']?.toString() ?? '',
                    ),
                    icon: Icons.info_outline_rounded,
                  ),
                  DashboardInfoRow(
                    label: 'Faskes asal',
                    value: source['name']?.toString() ?? '-',
                    icon: Icons.local_hospital_outlined,
                  ),
                  DashboardInfoRow(
                    label: 'Faskes tujuan',
                    value: destination['name']?.toString() ?? '-',
                    icon: Icons.apartment_rounded,
                  ),
                  DashboardInfoRow(
                    label: 'Poli / layanan',
                    value:
                        service['name']?.toString() ??
                        detail['specialty']?.toString() ??
                        '-',
                    icon: Icons.medical_information_outlined,
                  ),
                  DashboardInfoRow(
                    label: 'Jadwal',
                    value: detail['scheduled_at'] == null
                        ? 'Belum ditentukan'
                        : PortalFormatters.formatPortalDate(
                            detail['scheduled_at'],
                            includeTime: true,
                          ),
                    icon: Icons.event_available_rounded,
                  ),
                  if ((detail['reason']?.toString() ?? '').isNotEmpty) ...[
                    const SizedBox(height: 10),
                    const DashboardSectionTitle('Alasan Rujukan'),
                    const SizedBox(height: 5),
                    Text(
                      detail['reason'].toString(),
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                  ],
                  if (histories.isNotEmpty) ...[
                    const SizedBox(height: 15),
                    const DashboardSectionTitle('Riwayat Status'),
                    const SizedBox(height: 8),
                    for (final history in histories)
                      _ReferralTimelineItem(
                        title: PortalFormatters.referralStatusLabel(
                          history['to_status']?.toString() ?? '',
                        ),
                        description:
                            history['notes']?.toString().isNotEmpty == true
                            ? history['notes'].toString()
                            : PortalFormatters.formatPortalDate(
                                history['created_at'],
                              ),
                        done: true,
                        showLine: true,
                      ),
                  ],
                  if (documents.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    const DashboardSectionTitle('Dokumen Rujukan'),
                    const SizedBox(height: 6),
                    for (final document in documents)
                      Padding(
                        padding: const EdgeInsets.symmetric(vertical: 4),
                        child: Row(
                          children: [
                            const Icon(
                              Icons.description_outlined,
                              color: DashboardColors.mistBlue,
                              size: 16,
                            ),
                            const SizedBox(width: 7),
                            Expanded(
                              child: Text(
                                document['original_name']?.toString() ??
                                    'Dokumen',
                                style: dashboardTextStyle(size: 8),
                              ),
                            ),
                            DashboardSmallStatusPill(
                              PortalFormatters.documentStatusLabel(
                                document['verification_status']?.toString() ??
                                    'pending',
                              ),
                              active:
                                  document['verification_status'] == 'verified',
                            ),
                          ],
                        ),
                      ),
                  ],
                ],
              ),
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(dialogContext),
              child: const Text('Tutup'),
            ),
          ],
        );
      },
    ),
  );
}

class _ReferralTimelineItem extends StatelessWidget {
  const _ReferralTimelineItem({
    required this.title,
    required this.description,
    required this.done,
    required this.showLine,
  });

  final String title;
  final String description;
  final bool done;
  final bool showLine;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 12),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 22,
            child: Column(
              children: [
                Container(
                  width: 18,
                  height: 18,
                  decoration: BoxDecoration(
                    color: done
                        ? DashboardColors.iceBlue
                        : const Color(0xFFE1EEF2),
                    shape: BoxShape.circle,
                  ),
                  child: Icon(
                    done ? Icons.check_rounded : Icons.more_horiz_rounded,
                    color: done
                        ? Colors.white
                        : DashboardColors.secondaryText,
                    size: 12,
                  ),
                ),
                if (showLine)
                  Container(
                    width: 2,
                    height: 34,
                    color: done
                        ? DashboardColors.iceBlue.withValues(alpha: 0.55)
                        : const Color(0xFFDCEAF0),
                  ),
              ],
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.only(top: 1),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    title,
                    style: dashboardTextStyle(
                      color: done
                          ? DashboardColors.darkBlue
                          : DashboardColors.secondaryText,
                      size: 10,
                      weight: FontWeight.w800,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    description,
                    style: dashboardTextStyle(
                      color: DashboardColors.secondaryText,
                      size: 8,
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (done)
            const Icon(
              Icons.check_circle_rounded,
              color: Color(0xFF35B9AB),
              size: 15,
            ),
        ],
      ),
    );
  }
}
