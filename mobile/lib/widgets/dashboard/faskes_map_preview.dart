import 'package:flutter_map/flutter_map.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Pratinjau peta OpenStreetMap interaktif untuk lokasi fasilitas kesehatan.
class FaskesMapPreview extends StatelessWidget {
  const FaskesMapPreview({
    super.key,
    required this.mapController,
    required this.filteredFacilities,
    required this.selectedFilter,
    required this.selectedMapFacility,
    required this.osmLoading,
    required this.osmLoadFailed,
    required this.osmLoadError,
    required this.onMapReady,
    required this.onSelectMapFacility,
    required this.onClearMapSelection,
    required this.onOpenFacilityDetails,
    required this.onRetryOsm,
  });

  final MapController mapController;
  final List<Map<String, dynamic>> filteredFacilities;
  final String selectedFilter;
  final Map<String, dynamic>? selectedMapFacility;
  final bool osmLoading;
  final bool osmLoadFailed;
  final String? osmLoadError;
  final VoidCallback onMapReady;
  final ValueChanged<Map<String, dynamic>> onSelectMapFacility;
  final VoidCallback onClearMapSelection;
  final ValueChanged<Map<String, dynamic>> onOpenFacilityDetails;
  final VoidCallback onRetryOsm;

  void _zoomMap(double delta) {
    final currentZoom = mapController.camera.zoom;
    final nextZoom = (currentZoom + delta).clamp(8.0, 18.0).toDouble();
    mapController.move(mapController.camera.center, nextZoom);
  }

  @override
  Widget build(BuildContext context) {
    final mappedFacilities = filteredFacilities.where((facility) {
      return facility['latitude'] is num && facility['longitude'] is num;
    }).toList();

    final selectedFacilityIsVisible = mappedFacilities.any(
      (facility) => facility['name'] == selectedMapFacility?['name'],
    );

    return Column(
      mainAxisSize: MainAxisSize.min,
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          height: 210,
          clipBehavior: Clip.antiAlias,
          decoration: BoxDecoration(
            color: const Color(0xFFE2F0E8),
            borderRadius: BorderRadius.circular(21),
            border: Border.all(
              color: Colors.white.withValues(alpha: 0.9),
              width: 1.2,
            ),
          ),
          child: Stack(
            children: [
              Positioned.fill(
                child: FlutterMap(
                  mapController: mapController,
                  options: MapOptions(
                    initialCenter: const LatLng(-7.2860, 112.7615),
                    initialZoom: 12.2,
                    minZoom: 8,
                    maxZoom: 18,
                    onMapReady: onMapReady,
                  ),
                  children: [
                    TileLayer(
                      urlTemplate:
                          'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                      userAgentPackageName: 'com.example.rujukku_mobile',
                      maxNativeZoom: 19,
                    ),
                    MarkerLayer(
                      markers: mappedFacilities.map((facility) {
                        final isSelected =
                            selectedMapFacility?['name'] == facility['name'];
                        return Marker(
                          point: LatLng(
                            (facility['latitude'] as num).toDouble(),
                            (facility['longitude'] as num).toDouble(),
                          ),
                          width: 48,
                          height: 48,
                          child: _FacilityMapMarker(
                            isSelected: isSelected,
                            onTap: () => onSelectMapFacility(facility),
                          ),
                        );
                      }).toList(),
                    ),
                  ],
                ),
              ),
              Positioned(
                top: 11,
                right: 11,
                child: _MapOverlayLabel(
                  icon: Icons.local_hospital_rounded,
                  text: selectedFilter == 'Puskesmas'
                      ? 'Lokasi Puskesmas'
                      : selectedFilter == 'Klinik'
                      ? 'Lokasi Klinik'
                      : 'Lokasi Fasilitas Kesehatan',
                ),
              ),
              Positioned(
                top: 52,
                right: 11,
                child: _MapZoomControls(onZoom: _zoomMap),
              ),
              if (selectedFacilityIsVisible && selectedMapFacility != null)
                Positioned(
                  left: 10,
                  right: 10,
                  bottom: 38,
                  child: _SelectedMapFacilityCallout(
                    facility: selectedMapFacility!,
                    onDetail: () =>
                        onOpenFacilityDetails(selectedMapFacility!),
                    onClose: onClearMapSelection,
                  ),
                ),
              if (osmLoading)
                Positioned(
                  left: 14,
                  right: 14,
                  bottom: 43,
                  child: IgnorePointer(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 9,
                      ),
                      decoration: BoxDecoration(
                        color: Colors.white.withValues(alpha: 0.94),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: Row(
                        mainAxisAlignment: MainAxisAlignment.center,
                        children: [
                          const SizedBox(
                            width: 13,
                            height: 13,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: DashboardColors.iceBlue,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            'Mengambil lokasi fasilitas dari OpenStreetMap...',
                            style: dashboardTextStyle(
                              color: DashboardColors.secondaryText,
                              size: 9,
                              weight: FontWeight.w700,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              if (osmLoadFailed && !osmLoading)
                Positioned(
                  left: 14,
                  right: 14,
                  bottom: 43,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 7,
                    ),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.95),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            osmLoadError ??
                                'Lokasi OpenStreetMap belum dapat dimuat.',
                            style: dashboardTextStyle(
                              color: DashboardColors.secondaryText,
                              size: 8,
                              weight: FontWeight.w700,
                            ),
                          ),
                        ),
                        TextButton(
                          onPressed: onRetryOsm,
                          child: Text(
                            'Coba lagi',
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
            ],
          ),
        ),
        const SizedBox(height: 4),
        Align(
          alignment: Alignment.centerRight,
          child: Padding(
            padding: const EdgeInsets.only(right: 8),
            child: Text(
              '© OpenStreetMap',
              style: dashboardTextStyle(
                color: const Color(0xFF7893A0),
                size: 7,
                weight: FontWeight.w600,
              ),
            ),
          ),
        ),
      ],
    );
  }
}

class _MapZoomControls extends StatelessWidget {
  const _MapZoomControls({required this.onZoom});

  final ValueChanged<double> onZoom;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(4),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.93),
        borderRadius: BorderRadius.circular(13),
        border: Border.all(color: Colors.white, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: DashboardColors.darkBlue.withValues(alpha: 0.10),
            blurRadius: 10,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          _MapZoomButton(
            icon: Icons.add_rounded,
            tooltip: 'Perbesar peta',
            onPressed: () => onZoom(1),
          ),
          Container(width: 25, height: 1, color: const Color(0xFFDCEBF1)),
          _MapZoomButton(
            icon: Icons.remove_rounded,
            tooltip: 'Perkecil peta',
            onPressed: () => onZoom(-1),
          ),
        ],
      ),
    );
  }
}

class _MapZoomButton extends StatelessWidget {
  const _MapZoomButton({
    required this.icon,
    required this.tooltip,
    required this.onPressed,
  });

  final IconData icon;
  final String tooltip;
  final VoidCallback onPressed;

  @override
  Widget build(BuildContext context) {
    return Tooltip(
      message: tooltip,
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: onPressed,
          borderRadius: BorderRadius.circular(9),
          child: SizedBox(
            width: 36,
            height: 34,
            child: Icon(icon, color: DashboardColors.mistBlue, size: 21),
          ),
        ),
      ),
    );
  }
}

class _FacilityMapMarker extends StatelessWidget {
  const _FacilityMapMarker({
    required this.isSelected,
    required this.onTap,
  });

  final bool isSelected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 180),
        width: 42,
        height: 42,
        decoration: BoxDecoration(
          color: isSelected
              ? DashboardColors.iceBlue
              : DashboardColors.mistBlue,
          shape: BoxShape.circle,
          border: Border.all(color: Colors.white, width: isSelected ? 4 : 3),
          boxShadow: [
            BoxShadow(
              color: DashboardColors.darkBlue.withValues(alpha: 0.22),
              blurRadius: isSelected ? 15 : 10,
              offset: const Offset(0, 3),
            ),
          ],
        ),
        child: const Icon(
          Icons.local_hospital_rounded,
          color: Colors.white,
          size: 20,
        ),
      ),
    );
  }
}

class _MapOverlayLabel extends StatelessWidget {
  const _MapOverlayLabel({required this.icon, required this.text});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.9),
        borderRadius: BorderRadius.circular(11),
        border: Border.all(color: Colors.white, width: 1),
      ),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, color: DashboardColors.mistBlue, size: 13),
          const SizedBox(width: 5),
          Text(
            text,
            style: dashboardTextStyle(
              color: DashboardColors.darkBlue,
              size: 9,
              weight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }
}

class _SelectedMapFacilityCallout extends StatelessWidget {
  const _SelectedMapFacilityCallout({
    required this.facility,
    required this.onDetail,
    required this.onClose,
  });

  final Map<String, dynamic> facility;
  final VoidCallback onDetail;
  final VoidCallback onClose;

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.94),
        borderRadius: BorderRadius.circular(13),
        border: Border.all(color: Colors.white, width: 1.2),
        boxShadow: [
          BoxShadow(
            color: DashboardColors.darkBlue.withValues(alpha: 0.12),
            blurRadius: 12,
            offset: const Offset(0, 3),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 32,
            height: 32,
            decoration: BoxDecoration(
              color: const Color(0xFFE3F3FA),
              borderRadius: BorderRadius.circular(10),
            ),
            child: const Icon(
              Icons.local_hospital_rounded,
              color: DashboardColors.mistBlue,
              size: 18,
            ),
          ),
          const SizedBox(width: 9),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              mainAxisSize: MainAxisSize.min,
              children: [
                Text(
                  facility['name'].toString(),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: dashboardTextStyle(
                    color: DashboardColors.darkBlue,
                    size: 10,
                    weight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  facility['address'].toString(),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: dashboardTextStyle(
                    color: DashboardColors.secondaryText,
                    size: 8,
                  ),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: onDetail,
            style: TextButton.styleFrom(
              minimumSize: Size.zero,
              padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 6),
              tapTargetSize: MaterialTapTargetSize.shrinkWrap,
            ),
            child: Text(
              'Detail',
              style: dashboardTextStyle(
                color: DashboardColors.mistBlue,
                size: 9,
                weight: FontWeight.w800,
              ),
            ),
          ),
          IconButton(
            visualDensity: VisualDensity.compact,
            padding: EdgeInsets.zero,
            constraints: const BoxConstraints(minWidth: 30, minHeight: 30),
            onPressed: onClose,
            icon: const Icon(
              Icons.close_rounded,
              size: 17,
              color: DashboardColors.secondaryText,
            ),
          ),
        ],
      ),
    );
  }
}
