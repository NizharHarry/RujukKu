import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../../utils/portal_formatters.dart';
import '../../../widgets/common/dashboard_primitives.dart';
import '../../../widgets/dashboard/dashboard_header.dart';
import '../../../widgets/dashboard/emergency_banner.dart';

/// Tab 1 (Beranda): ringkasan profil, akses cepat, dokumen, antrean, dan notifikasi.
class HomeTab extends StatelessWidget {
  const HomeTab({
    super.key,
    required this.profileName,
    required this.profileAddress,
    required this.unreadNotificationCount,
    required this.notificationsLoaded,
    required this.hasUnreadNotifications,
    required this.queuesLoading,
    required this.queuesError,
    required this.patientQueues,
    required this.documentsLoading,
    required this.referralsLoading,
    required this.documentsError,
    required this.referralsError,
    required this.allPatientDocuments,
    required this.onOpenNotifications,
    required this.onGoToTab,
    required this.onReloadQueues,
    required this.onReloadDocumentsAndReferrals,
    required this.onEmergencyTap,
  });

  final String profileName;
  final String profileAddress;
  final int unreadNotificationCount;
  final bool notificationsLoaded;
  final bool hasUnreadNotifications;
  final bool queuesLoading;
  final String? queuesError;
  final List<Map<String, dynamic>> patientQueues;
  final bool documentsLoading;
  final bool referralsLoading;
  final String? documentsError;
  final String? referralsError;
  final List<Map<String, dynamic>> allPatientDocuments;
  final VoidCallback onOpenNotifications;
  final ValueChanged<int> onGoToTab;
  final VoidCallback onReloadQueues;
  final Future<void> Function() onReloadDocumentsAndReferrals;
  final VoidCallback onEmergencyTap;

  @override
  Widget build(BuildContext context) {
    return DashboardScrollPage(
      children: [
        DashboardHeader(
          hasUnreadNotifications: hasUnreadNotifications,
          onNotificationsTap: onOpenNotifications,
          onProfileTap: () => onGoToTab(4),
        ),
        const SizedBox(height: 20),
        GlassSurface(
          padding: 16,
          radius: 22,
          opacity: 0.52,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const DashboardEyebrow('LAYANAN RUJUKAN KESEHATAN'),
              const SizedBox(height: 6),
              Text(
                profileName == 'Memuat profil...'
                    ? 'Selamat datang di RujukKu'
                    : 'Selamat datang, $profileName',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: GoogleFonts.epilogue(
                  color: DashboardColors.darkBlue,
                  fontSize: 19,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 5),
              Text(
                'Pantau proses rujukan dan temukan fasilitas kesehatan dengan lebih mudah.',
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 10,
                ),
              ),
              const SizedBox(height: 13),
              Row(
                children: [
                  const DashboardIconBox(icon: Icons.location_on_rounded),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const DashboardEyebrow('LOKASI ANDA'),
                        Text(
                          profileAddress.trim().isEmpty
                              ? 'Surabaya, Jawa Timur'
                              : profileAddress,
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: dashboardTextStyle(
                            size: 11,
                            weight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ),
                  TextButton(
                    onPressed: () => onGoToTab(4),
                    child: Text(
                      'Profil',
                      style: dashboardTextStyle(
                        color: DashboardColors.mistBlue,
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 20),
        const DashboardSectionTitle('Akses Cepat'),
        const SizedBox(height: 10),
        Row(
          children: [
            _QuickActionCard(
              icon: Icons.local_hospital_rounded,
              title: 'Cari Faskes',
              subtitle: 'Temukan rumah sakit',
              onTap: () => onGoToTab(1),
            ),
            const SizedBox(width: 10),
            _QuickActionCard(
              icon: Icons.folder_open_rounded,
              title: 'Dokumen',
              subtitle: 'Periksa kelengkapan',
              onTap: () => onGoToTab(3),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            _QuickActionCard(
              icon: Icons.confirmation_number_rounded,
              title: 'Riwayat Rujukan',
              subtitle: 'Lihat perjalanan rujukan',
              onTap: () => onGoToTab(2),
            ),
            const SizedBox(width: 10),
            _QuickActionCard(
              icon: Icons.person_outline_rounded,
              title: 'Profil Saya',
              subtitle: 'Data dan BPJS',
              onTap: () => onGoToTab(4),
            ),
          ],
        ),
        const SizedBox(height: 20),
        Row(
          children: [
            const Expanded(
              child: DashboardSectionTitle('Kesiapan Dokumen'),
            ),
            TextButton(
              onPressed: () => onGoToTab(3),
              child: Text(
                'Buka dokumen',
                style: dashboardTextStyle(
                  color: DashboardColors.mistBlue,
                  size: 9,
                  weight: FontWeight.w800,
                ),
              ),
            ),
          ],
        ),
        _HomeDocumentReadinessCard(
          documentsLoading: documentsLoading,
          referralsLoading: referralsLoading,
          documentsError: documentsError,
          referralsError: referralsError,
          documents: allPatientDocuments,
          onReload: onReloadDocumentsAndReferrals,
        ),
        const SizedBox(height: 20),
        Row(
          children: [
            const Expanded(
              child: DashboardSectionTitle('Ringkasan Antrean'),
            ),
            IconButton(
              tooltip: 'Muat ulang antrean',
              visualDensity: VisualDensity.compact,
              onPressed: queuesLoading ? null : onReloadQueues,
              icon: const Icon(
                Icons.refresh_rounded,
                color: DashboardColors.mistBlue,
              ),
            ),
          ],
        ),
        const SizedBox(height: 8),
        _HomeQueueSummaryCard(
          queuesLoading: queuesLoading,
          queuesError: queuesError,
          patientQueues: patientQueues,
          onReloadQueues: onReloadQueues,
        ),
        const SizedBox(height: 16),
        _HomeNotificationSummaryCard(
          notificationsLoaded: notificationsLoaded,
          unreadNotificationCount: unreadNotificationCount,
          onOpenNotifications: onOpenNotifications,
        ),
        const SizedBox(height: 18),
        EmergencyBanner(onEmergencyTap: onEmergencyTap),
      ],
    );
  }
}

class _QuickActionCard extends StatelessWidget {
  const _QuickActionCard({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(18),
        child: GlassSurface(
          padding: 13,
          radius: 18,
          opacity: 0.48,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              DashboardIconBox(icon: icon),
              const SizedBox(height: 10),
              Text(
                title,
                style: dashboardTextStyle(size: 11, weight: FontWeight.w800),
              ),
              const SizedBox(height: 3),
              Text(
                subtitle,
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 8,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _HomeDocumentReadinessCard extends StatelessWidget {
  const _HomeDocumentReadinessCard({
    required this.documentsLoading,
    required this.referralsLoading,
    required this.documentsError,
    required this.referralsError,
    required this.documents,
    required this.onReload,
  });

  final bool documentsLoading;
  final bool referralsLoading;
  final String? documentsError;
  final String? referralsError;
  final List<Map<String, dynamic>> documents;
  final Future<void> Function() onReload;

  @override
  Widget build(BuildContext context) {
    if (documentsLoading || referralsLoading) {
      return const GlassSurface(
        padding: 18,
        child: Center(
          child: CircularProgressIndicator(color: DashboardColors.iceBlue),
        ),
      );
    }

    if (documentsError != null || referralsError != null) {
      return GlassSurface(
        padding: 14,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Status dokumen belum dapat dihitung.',
              style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
            ),
            const SizedBox(height: 5),
            Text(
              documentsError ?? referralsError ?? '',
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
            Align(
              alignment: Alignment.centerRight,
              child: TextButton(
                onPressed: onReload,
                child: const Text('Muat ulang'),
              ),
            ),
          ],
        ),
      );
    }

    final total = documents.length;
    final verified = documents
        .where((document) => document['verification_status'] == 'verified')
        .length;
    final waiting = total - verified;
    final completion = total == 0 ? 0.0 : verified / total;

    final readinessText = total == 0
        ? 'Belum ada dokumen yang diunggah.'
        : waiting == 0
        ? 'Semua dokumen yang tersedia telah terverifikasi.'
        : '$waiting dokumen masih menunggu verifikasi atau perlu diperiksa.';

    return GlassSurface(
      padding: 14,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.verified_user_rounded,
                color: DashboardColors.mistBlue,
                size: 20,
              ),
              const SizedBox(width: 8),
              Expanded(
                child: Text(
                  'Dokumen terverifikasi',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
              ),
              Text(
                '$verified/$total',
                style: GoogleFonts.epilogue(
                  color: DashboardColors.mistBlue,
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          ClipRRect(
            borderRadius: BorderRadius.circular(20),
            child: LinearProgressIndicator(
              value: completion,
              minHeight: 8,
              backgroundColor: const Color(0xFFDCEEF4),
              valueColor: const AlwaysStoppedAnimation<Color>(
                DashboardColors.iceBlue,
              ),
            ),
          ),
          const SizedBox(height: 8),
          Text(
            readinessText,
            style: dashboardTextStyle(
              color: DashboardColors.secondaryText,
              size: 9,
            ),
          ),
        ],
      ),
    );
  }
}

class _HomeQueueSummaryCard extends StatelessWidget {
  const _HomeQueueSummaryCard({
    required this.queuesLoading,
    required this.queuesError,
    required this.patientQueues,
    required this.onReloadQueues,
  });

  final bool queuesLoading;
  final String? queuesError;
  final List<Map<String, dynamic>> patientQueues;
  final VoidCallback onReloadQueues;

  @override
  Widget build(BuildContext context) {
    if (queuesLoading) {
      return const GlassSurface(
        padding: 22,
        radius: 21,
        child: Center(
          child: CircularProgressIndicator(color: DashboardColors.iceBlue),
        ),
      );
    }

    if (queuesError != null) {
      return GlassSurface(
        padding: 15,
        radius: 21,
        child: Column(
          children: [
            const Icon(
              Icons.cloud_off_rounded,
              color: DashboardColors.secondaryText,
              size: 25,
            ),
            const SizedBox(height: 8),
            Text(
              'Data antrean belum dapat dimuat.',
              textAlign: TextAlign.center,
              style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
            ),
            const SizedBox(height: 5),
            Text(
              queuesError!,
              textAlign: TextAlign.center,
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
            const SizedBox(height: 8),
            TextButton.icon(
              onPressed: onReloadQueues,
              icon: const Icon(Icons.refresh_rounded, size: 15),
              label: const Text('Coba lagi'),
            ),
          ],
        ),
      );
    }

    if (patientQueues.isEmpty) {
      return GlassSurface(
        padding: 20,
        radius: 21,
        child: Column(
          children: [
            const Icon(
              Icons.confirmation_number_outlined,
              color: DashboardColors.secondaryText,
              size: 30,
            ),
            const SizedBox(height: 9),
            Text(
              'Belum ada antrean',
              style: dashboardTextStyle(size: 11, weight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              'Informasi fasilitas, layanan, kode, dan jadwal pemeriksaan akan muncul setelah Anda mengambil antrean.',
              textAlign: TextAlign.center,
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
          ],
        ),
      );
    }

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        for (final queue in patientQueues) ...[
          _HomeQueueCard(queue: queue),
          const SizedBox(height: 10),
        ],
      ],
    );
  }
}

class _HomeQueueCard extends StatelessWidget {
  const _HomeQueueCard({required this.queue});

  final Map<String, dynamic> queue;

  @override
  Widget build(BuildContext context) {
    final schedule = PortalFormatters.queueMap(queue['service_schedule']);
    final healthcareService = PortalFormatters.queueMap(
      schedule['healthcare_service'],
    );
    final facility = PortalFormatters.queueMap(healthcareService['facility']);
    final referral = PortalFormatters.queueMap(queue['referral']);

    final facilityName = PortalFormatters.queueText([
      facility['name'],
      healthcareService['facility_name'],
      schedule['facility_name'],
      queue['facility_name'],
    ]);

    final serviceName = PortalFormatters.queueText([
      healthcareService['name'],
      schedule['service_name'],
      schedule['specialty'],
      queue['service_name'],
      queue['specialty'],
    ]);

    final bookingCode = PortalFormatters.queueText([queue['booking_code']]);
    final referralCode = PortalFormatters.queueText([
      referral['code'],
      referral['referral_code'],
      queue['referral_code'],
    ]);
    final queueNumber = PortalFormatters.queueText([queue['queue_number']]);
    final status = PortalFormatters.queueText([queue['status']]).toLowerCase();

    final scheduleLabel = PortalFormatters.queueScheduleLabel(schedule);
    final isActive =
        status != 'completed' && status != 'cancelled' && status != 'canceled';

    return GlassSurface(
      padding: 15,
      radius: 21,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const DashboardBadge(
                text: 'BOOKING ANTREAN',
                background: Color(0xFF35BFD1),
                foreground: Colors.white,
                icon: Icons.confirmation_number_rounded,
              ),
              const Spacer(),
              DashboardSmallStatusPill(
                PortalFormatters.queueStatusLabel(status),
                active: isActive,
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (facilityName.isNotEmpty) ...[
            Text(
              facilityName,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: GoogleFonts.epilogue(
                color: DashboardColors.mistBlue,
                fontSize: 17,
                fontWeight: FontWeight.w800,
              ),
            ),
            const SizedBox(height: 4),
          ],
          if (serviceName.isNotEmpty) ...[
            Text(
              serviceName,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 9,
              ),
            ),
            const SizedBox(height: 10),
          ],
          if (bookingCode.isNotEmpty)
            DashboardInfoRow(
              label: 'Kode booking',
              value: bookingCode,
              icon: Icons.tag_rounded,
            ),
          if (referralCode.isNotEmpty)
            DashboardInfoRow(
              label: 'Kode rujukan',
              value: referralCode,
              icon: Icons.assignment_rounded,
            ),
          if (queueNumber.isNotEmpty)
            DashboardInfoRow(
              label: 'Nomor antrean',
              value: queueNumber,
              icon: Icons.confirmation_number_rounded,
            ),
          DashboardInfoRow(
            label: 'Jadwal pemeriksaan',
            value: scheduleLabel,
            icon: Icons.event_available_rounded,
          ),
        ],
      ),
    );
  }
}

class _HomeNotificationSummaryCard extends StatelessWidget {
  const _HomeNotificationSummaryCard({
    required this.notificationsLoaded,
    required this.unreadNotificationCount,
    required this.onOpenNotifications,
  });

  final bool notificationsLoaded;
  final int unreadNotificationCount;
  final VoidCallback onOpenNotifications;

  @override
  Widget build(BuildContext context) {
    return GlassSurface(
      padding: 13,
      radius: 18,
      opacity: 0.40,
      child: Row(
        children: [
          const DashboardIconBox(icon: Icons.notifications_active_outlined),
          const SizedBox(width: 10),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Notifikasi',
                  style: dashboardTextStyle(size: 10, weight: FontWeight.w800),
                ),
                const SizedBox(height: 3),
                Text(
                  !notificationsLoaded
                      ? 'Memuat status notifikasi...'
                      : unreadNotificationCount == 0
                      ? 'Tidak ada notifikasi yang belum dibaca.'
                      : '$unreadNotificationCount notifikasi belum dibaca.',
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: onOpenNotifications,
            child: Text(
              'Lihat',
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
