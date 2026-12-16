import 'package:flutter_map/flutter_map.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../../widgets/common/dashboard_primitives.dart';
import '../../../widgets/dashboard/dashboard_header.dart';
import '../../../widgets/dashboard/emergency_banner.dart';
import '../../../widgets/dashboard/faskes_filter_chips.dart';
import '../../../widgets/dashboard/faskes_map_preview.dart';
import '../../../widgets/dashboard/faskes_search_bar.dart';
import '../../../widgets/dashboard/featured_faskes_card.dart';
import '../../../widgets/dashboard/location_bar.dart';
import '../../../widgets/dashboard/nearby_faskes_card.dart';
import '../../faskes/facility_booking_screen.dart';

/// Tab 2 (Faskes): pencarian, filter, peta OpenStreetMap, dan detail fasilitas.
class FaskesTab extends StatelessWidget {
  const FaskesTab({
    super.key,
    required this.filteredFacilities,
    required this.selectedFacilityDetails,
    required this.searchController,
    required this.selectedFilter,
    required this.selectedAdvancedFilters,
    required this.visibleFacilityCount,
    required this.mapController,
    required this.selectedMapFacility,
    required this.osmLoading,
    required this.osmLoadFailed,
    required this.osmLoadError,
    required this.hasUnreadNotifications,
    required this.onNotificationsTap,
    required this.onProfileTap,
    required this.onMessage,
    required this.onSearchChanged,
    required this.onSelectFilter,
    required this.onOpenAdvancedFilterSheet,
    required this.onRemoveAdvancedFilter,
    required this.onMapReady,
    required this.onSelectMapFacility,
    required this.onClearMapSelection,
    required this.onRetryOsm,
    required this.onOpenFacilityDetails,
    required this.onBackToFacilityList,
    required this.onOpenRecommendedFacility,
    required this.onResetSearch,
    required this.onShowMoreFacilities,
    required this.onBookingReturned,
    required this.onEmergencyTap,
  });

  final List<Map<String, dynamic>> filteredFacilities;
  final Map<String, dynamic>? selectedFacilityDetails;
  final TextEditingController searchController;
  final String selectedFilter;
  final Set<String> selectedAdvancedFilters;
  final int visibleFacilityCount;
  final MapController mapController;
  final Map<String, dynamic>? selectedMapFacility;
  final bool osmLoading;
  final bool osmLoadFailed;
  final String? osmLoadError;
  final bool hasUnreadNotifications;
  final VoidCallback onNotificationsTap;
  final VoidCallback onProfileTap;
  final ValueChanged<String> onMessage;
  final ValueChanged<String> onSearchChanged;
  final ValueChanged<String> onSelectFilter;
  final VoidCallback onOpenAdvancedFilterSheet;
  final ValueChanged<String> onRemoveAdvancedFilter;
  final VoidCallback onMapReady;
  final ValueChanged<Map<String, dynamic>> onSelectMapFacility;
  final VoidCallback onClearMapSelection;
  final VoidCallback onRetryOsm;
  final ValueChanged<Map<String, dynamic>> onOpenFacilityDetails;
  final VoidCallback onBackToFacilityList;
  final VoidCallback onOpenRecommendedFacility;
  final VoidCallback onResetSearch;
  final ValueChanged<int> onShowMoreFacilities;
  final Future<void> Function() onBookingReturned;
  final VoidCallback onEmergencyTap;

  @override
  Widget build(BuildContext context) {
    if (selectedFacilityDetails != null) {
      return FacilityDetailView(
        facility: selectedFacilityDetails!,
        onBack: onBackToFacilityList,
        onMessage: onMessage,
        onBookingReturned: onBookingReturned,
      );
    }

    return DashboardScrollPage(
      children: [
        DashboardHeader(
          hasUnreadNotifications: hasUnreadNotifications,
          onNotificationsTap: onNotificationsTap,
          onProfileTap: onProfileTap,
        ),
        const SizedBox(height: 20),
        LocationBar(
          onChangeTap: () =>
              onMessage('Pemilihan lokasi akan diintegrasikan dengan GPS.'),
        ),
        const SizedBox(height: 15),
        FaskesSearchBar(
          controller: searchController,
          onChanged: onSearchChanged,
        ),
        const SizedBox(height: 12),
        FaskesFilterChips(
          selectedFilter: selectedFilter,
          onSelectFilter: onSelectFilter,
        ),
        const SizedBox(height: 9),
        AdvancedFilterControl(
          selectedAdvancedFilters: selectedAdvancedFilters,
          onOpenSheet: onOpenAdvancedFilterSheet,
          onRemoveFilter: onRemoveAdvancedFilter,
        ),
        const SizedBox(height: 17),
        FaskesMapPreview(
          mapController: mapController,
          filteredFacilities: filteredFacilities,
          selectedFilter: selectedFilter,
          selectedMapFacility: selectedMapFacility,
          osmLoading: osmLoading,
          osmLoadFailed: osmLoadFailed,
          osmLoadError: osmLoadError,
          onMapReady: onMapReady,
          onSelectMapFacility: onSelectMapFacility,
          onClearMapSelection: onClearMapSelection,
          onOpenFacilityDetails: onOpenFacilityDetails,
          onRetryOsm: onRetryOsm,
        ),
        const SizedBox(height: 22),
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 280),
          reverseDuration: const Duration(milliseconds: 180),
          switchInCurve: Curves.easeOutCubic,
          switchOutCurve: Curves.easeInCubic,
          transitionBuilder: (child, animation) {
            final offsetAnimation = Tween<Offset>(
              begin: const Offset(0, 0.025),
              end: Offset.zero,
            ).animate(animation);
            return FadeTransition(
              opacity: animation,
              child: SlideTransition(position: offsetAnimation, child: child),
            );
          },
          child: _buildFilterContent(filteredFacilities),
        ),
      ],
    );
  }

  List<Widget> _buildFacilityResultList(List<Map<String, dynamic>> facilities) {
    final visibleFacilities = facilities
        .take(visibleFacilityCount)
        .toList(growable: false);

    return [
      ...visibleFacilities.map(
        (facility) => NearbyFaskesCard(
          facility: facility,
          onTap: () => onOpenFacilityDetails(facility),
        ),
      ),
      if (facilities.length > visibleFacilities.length) ...[
        const SizedBox(height: 2),
        Center(
          child: OutlinedButton.icon(
            onPressed: () {
              final nextCount = (visibleFacilityCount + 12)
                  .clamp(0, facilities.length)
                  .toInt();
              onShowMoreFacilities(nextCount);
            },
            icon: const Icon(Icons.expand_more_rounded, size: 18),
            label: Text(
              'Tampilkan 12 fasilitas lainnya',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 10,
                weight: FontWeight.w800,
              ),
            ),
            style: OutlinedButton.styleFrom(
              foregroundColor: DashboardColors.mistBlue,
              side: BorderSide(
                color: DashboardColors.mistBlue.withValues(alpha: 0.24),
              ),
              backgroundColor: Colors.white.withValues(alpha: 0.42),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(24),
              ),
              padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 11),
            ),
          ),
        ),
        const SizedBox(height: 12),
      ],
    ];
  }

  Widget _buildFilterContent(List<Map<String, dynamic>> facilities) {
    final searchQuery = searchController.text.trim();

    if (searchQuery.isNotEmpty) {
      return Column(
        key: const ValueKey<String>('search-content'),
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          DashboardSectionTitle(
            'Hasil Pencarian',
            action: '${facilities.length} hasil',
          ),
          const SizedBox(height: 10),
          if (facilities.isEmpty)
            EmptyFilterResultCard(onResetSearch: onResetSearch)
          else
            ..._buildFacilityResultList(facilities),
          const SizedBox(height: 8),
          EmergencyBanner(onEmergencyTap: onEmergencyTap),
        ],
      );
    }

    if (selectedFilter == 'Semua') {
      return Column(
        key: const ValueKey<String>('filter-content-semua'),
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const DashboardSectionTitle(
            'Rekomendasi Rujukan Utama',
            action: 'Diprioritaskan',
          ),
          const SizedBox(height: 10),
          FeaturedFaskesCard(
            onTap: onOpenRecommendedFacility,
            onMessage: onMessage,
          ),
          const SizedBox(height: 21),
          DashboardSectionTitle(
            'Faskes Terdekat Lainnya',
            action: 'Lihat Semua (${facilities.length})',
          ),
          const SizedBox(height: 10),
          if (facilities.isEmpty)
            EmptyFilterResultCard(onResetSearch: onResetSearch)
          else
            ..._buildFacilityResultList(facilities),
          const SizedBox(height: 8),
          EmergencyBanner(onEmergencyTap: onEmergencyTap),
        ],
      );
    }

    late final String title;
    late final String description;
    late final IconData icon;

    switch (selectedFilter) {
      case 'Tipe A':
        title = 'Rumah Sakit Tipe A';
        description =
            'Rumah sakit berkelas A pada direktori klasifikasi yang digunakan untuk katalog awal RujukKu.';
        icon = Icons.local_hospital_rounded;
        break;
      case 'Tipe B':
        title = 'Rumah Sakit Tipe B';
        description =
            'Rumah sakit berkelas B pada direktori klasifikasi yang digunakan untuk katalog awal RujukKu.';
        icon = Icons.health_and_safety_rounded;
        break;
      case 'Puskesmas':
        title = 'Puskesmas Terdekat';
        description =
            'Daftar 63 Puskesmas Kota Surabaya. Penanda 24 jam ditampilkan pada fasilitas rawat inap berdasarkan publikasi Pemkot.';
        icon = Icons.medical_services_rounded;
        break;
      case 'Klinik':
        title = 'Klinik Pratama & Utama';
        description =
            'Katalog klinik yang tercantum pada peta sarana kesehatan eHealth Dinas Kesehatan Kota Surabaya. Detail alamat, layanan, dan jam praktik perlu dikonfirmasi.';
        icon = Icons.medical_information_rounded;
        break;
      case 'Buka 24 Jam':
        title = 'Fasilitas Buka 24 Jam';
        description =
            'Menampilkan fasilitas yang memiliki penanda layanan UGD atau rawat inap 24 jam pada sumber data yang tersedia.';
        icon = Icons.access_time_filled_rounded;
        break;
      case 'BPJS Aktif':
        title = 'Faskes dengan BPJS Aktif';
        description =
            'Fasilitas yang pada data ini ditandai menerima layanan peserta BPJS.';
        icon = Icons.verified_user_rounded;
        break;
      default:
        title = 'Fasilitas Kesehatan';
        description = 'Daftar fasilitas sesuai filter yang dipilih.';
        icon = Icons.local_hospital_rounded;
    }

    return Column(
      key: ValueKey<String>('filter-content-$selectedFilter'),
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        FilterSummaryCard(
          title: title,
          description: description,
          icon: icon,
          resultCount: facilities.length,
        ),
        const SizedBox(height: 20),
        Row(
          children: [
            Expanded(child: DashboardSectionTitle('Daftar $title')),
            Text(
              '${facilities.length} hasil',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 9,
                weight: FontWeight.w800,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (facilities.isEmpty)
          EmptyFilterResultCard(onResetSearch: onResetSearch)
        else
          ..._buildFacilityResultList(facilities),
        const SizedBox(height: 8),
        EmergencyBanner(onEmergencyTap: onEmergencyTap),
      ],
    );
  }
}

/// Halaman detail informasi fasilitas kesehatan beserta tombol booking jadwal.
class FacilityDetailView extends StatelessWidget {
  const FacilityDetailView({
    super.key,
    required this.facility,
    required this.onBack,
    required this.onMessage,
    required this.onBookingReturned,
  });

  final Map<String, dynamic> facility;
  final VoidCallback onBack;
  final ValueChanged<String> onMessage;
  final Future<void> Function() onBookingReturned;

  @override
  Widget build(BuildContext context) {
    final name = facility['name']?.toString() ?? 'Fasilitas Kesehatan';
    final category = facility['category']?.toString() ?? 'Fasilitas Kesehatan';
    final type = facility['type']?.toString() ?? 'Klasifikasi belum tersedia';
    final address = facility['address']?.toString() ?? 'Alamat belum tersedia';
    final phone = facility['phone']?.toString();
    final databaseServiceSummary =
        facility['databaseServiceSummary']?.toString();
    final service = databaseServiceSummary?.trim().isNotEmpty == true
        ? databaseServiceSummary!
        : (facility['service']?.toString() ??
              'Informasi layanan belum tersedia.');
    final operationalHours = facility['operationalHours']?.toString();
    final isOpen24Hours = facility['open24Hours'] == true;
    final isBpjs = facility['bpjs'];
    final isSoetomo = name.toLowerCase().contains('soetomo');
    final hasCoordinates =
        facility['latitude'] is num && facility['longitude'] is num;

    final bpjsStatus = isBpjs == true
        ? 'Tercatat menerima BPJS'
        : isBpjs == false
        ? 'Tidak tercatat menerima BPJS'
        : 'Belum terverifikasi';
    final hoursStatus = isOpen24Hours
        ? 'Layanan 24 jam'
        : operationalHours != null && operationalHours.trim().isNotEmpty
        ? operationalHours
        : 'Informasi jam operasional belum tersedia';
    final phoneStatus = phone != null && phone.trim().isNotEmpty
        ? phone
        : 'Nomor telepon belum tersedia';
    final bedsInfo = facility['beds']?.toString();
    final queueInfo = facility['queue']?.toString();
    final hasBedsInfo =
        bedsInfo != null &&
        bedsInfo.trim().isNotEmpty &&
        !bedsInfo.toLowerCase().contains('tidak tersedia') &&
        !bedsInfo.toLowerCase().contains('belum tersedia');
    final hasQueueInfo =
        queueInfo != null &&
        queueInfo.trim().isNotEmpty &&
        !queueInfo.toLowerCase().contains('tidak tersedia') &&
        !queueInfo.toLowerCase().contains('belum tersedia');

    return DashboardScrollPage(
      children: [
        Row(
          children: [
            Material(
              color: Colors.white.withValues(alpha: 0.68),
              borderRadius: BorderRadius.circular(14),
              child: InkWell(
                onTap: onBack,
                borderRadius: BorderRadius.circular(14),
                child: const SizedBox(
                  width: 44,
                  height: 44,
                  child: Icon(
                    Icons.arrow_back_rounded,
                    color: DashboardColors.mistBlue,
                    size: 22,
                  ),
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Detail Fasilitas',
                    style: GoogleFonts.epilogue(
                      color: DashboardColors.darkBlue,
                      fontSize: 18,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  Text(
                    'Informasi fasilitas kesehatan',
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
        const SizedBox(height: 18),
        GlassSurface(
          padding: 16,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Wrap(
                spacing: 7,
                runSpacing: 7,
                children: [
                  DashboardBadge(
                    text: category,
                    background: const Color(0xFFE3F3FB),
                    foreground: DashboardColors.mistBlue,
                    icon: Icons.local_hospital_rounded,
                  ),
                  DashboardBadge(
                    text: type,
                    background: const Color(0xFF3DC0D6),
                    foreground: Colors.white,
                  ),
                  if (isOpen24Hours)
                    const DashboardBadge(
                      text: 'Layanan 24 Jam',
                      background: Color(0xFFE4F6ED),
                      foreground: Color(0xFF24885B),
                      icon: Icons.access_time_rounded,
                    ),
                  if (isBpjs == true)
                    const DashboardBadge(
                      text: 'BPJS Aktif',
                      background: Color(0xFFE1F6F2),
                      foreground: Color(0xFF169B91),
                      icon: Icons.verified_rounded,
                    ),
                ],
              ),
              const SizedBox(height: 14),
              Text(
                name,
                style: GoogleFonts.epilogue(
                  color: DashboardColors.mistBlue,
                  fontSize: 21,
                  fontWeight: FontWeight.w800,
                ),
              ),
              const SizedBox(height: 5),
              Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Icon(
                    Icons.location_on_outlined,
                    color: DashboardColors.mistBlue,
                    size: 16,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      address,
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 10,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 16),
              DashboardSoftInfoStrip(
                leading: Icon(
                  isBpjs == true
                      ? Icons.verified_rounded
                      : Icons.info_outline_rounded,
                  color: isBpjs == true
                      ? const Color(0xFF25A99B)
                      : DashboardColors.mistBlue,
                  size: 15,
                ),
                title: 'Status BPJS',
                trailing: bpjsStatus,
              ),
              const SizedBox(height: 15),
              Row(
                children: [
                  const Icon(
                    Icons.medical_information_outlined,
                    color: DashboardColors.mistBlue,
                    size: 17,
                  ),
                  const SizedBox(width: 7),
                  Text(
                    'Informasi Fasilitas',
                    style: dashboardTextStyle(
                      color: DashboardColors.mistBlue,
                      size: 12,
                      weight: FontWeight.w800,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              DashboardInfoRow(
                label: 'Jenis fasilitas',
                value: category,
                icon: Icons.local_hospital_outlined,
              ),
              DashboardInfoRow(
                label: 'Klasifikasi',
                value: type,
                icon: Icons.verified_outlined,
              ),
              DashboardInfoRow(
                label: 'Jam operasional',
                value: hoursStatus,
                icon: Icons.access_time_rounded,
              ),
              DashboardInfoRow(
                label: 'Nomor telepon',
                value: phoneStatus,
                icon: Icons.phone_outlined,
              ),
              DashboardInfoRow(
                label: 'Sumber data',
                value: facility['databaseFacilityId'] != null
                    ? 'Database RujukKu'
                    : (facility['source']?.toString() ?? 'Belum tersedia'),
                icon: Icons.storage_outlined,
              ),
              DashboardInfoRow(
                label: 'Lokasi peta',
                value: hasCoordinates
                    ? 'Tersedia pada OpenStreetMap'
                    : 'Koordinat belum tersedia',
                icon: Icons.map_outlined,
              ),
              const SizedBox(height: 5),
              GlassSurface(
                padding: 12,
                radius: 15,
                opacity: 0.34,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Layanan Kesehatan',
                      style: dashboardTextStyle(
                        color: DashboardColors.mistBlue,
                        size: 10,
                        weight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 6),
                    Text(
                      service,
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                  ],
                ),
              ),
              if (hasBedsInfo) ...[
                const SizedBox(height: 12),
                DashboardInfoRow(
                  label: 'Tempat tidur',
                  value: bedsInfo,
                  icon: Icons.bed_outlined,
                ),
              ],
              if (hasQueueInfo) ...[
                const SizedBox(height: 8),
                DashboardInfoRow(
                  label: 'Informasi antrean',
                  value: queueInfo,
                  icon: Icons.confirmation_number_outlined,
                ),
              ],
              if (isSoetomo) ...[
                const SizedBox(height: 12),
                const FacilityBedSimulationSection(),
                const SizedBox(height: 15),
                const FacilityDestinationInformationCard(),
                const SizedBox(height: 16),
                FacilityDutyDoctorSection(onMessage: onMessage),
              ],
            ],
          ),
        ),
        if (int.tryParse((facility['databaseFacilityId'] ?? '').toString()) !=
            null) ...[
          const SizedBox(height: 14),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: () async {
                await Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => FacilityBookingScreen(facility: facility),
                  ),
                );
                await onBookingReturned();
              },
              icon: const Icon(Icons.calendar_month_rounded),
              label: const Text('Lihat Layanan, Dokter & Jadwal'),
              style: FilledButton.styleFrom(
                backgroundColor: DashboardColors.iceBlue,
                foregroundColor: Colors.white,
                padding: const EdgeInsets.symmetric(vertical: 15),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(15),
                ),
              ),
            ),
          ),
        ],
        const SizedBox(height: 14),
        if (!isSoetomo)
          GlassSurface(
            padding: 13,
            radius: 18,
            child: Row(
              children: [
                const Icon(
                  Icons.info_outline_rounded,
                  color: DashboardColors.mistBlue,
                  size: 17,
                ),
                const SizedBox(width: 9),
                Expanded(
                  child: Text(
                    'Informasi yang belum tersedia dapat dikonfirmasi langsung kepada fasilitas kesehatan.',
                    style: dashboardTextStyle(
                      color: DashboardColors.secondaryText,
                      size: 9,
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }
}
