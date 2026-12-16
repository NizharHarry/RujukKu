import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../data/surabaya_facilities_catalog.dart';
import '../../utils/facility_filter_helper.dart';
import '../common/dashboard_primitives.dart';

/// Chip filter cepat kategori fasilitas kesehatan.
class FaskesFilterChips extends StatelessWidget {
  const FaskesFilterChips({
    super.key,
    required this.selectedFilter,
    required this.onSelectFilter,
  });

  final String selectedFilter;
  final ValueChanged<String> onSelectFilter;

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: 44,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        physics: const BouncingScrollPhysics(),
        padding: const EdgeInsets.only(right: 4),
        itemCount: dashboardFilterOptions.length,
        separatorBuilder: (context, index) => const SizedBox(width: 8),
        itemBuilder: (context, index) {
          final filter = dashboardFilterOptions[index];
          final selected = filter == selectedFilter;

          return Semantics(
            button: true,
            selected: selected,
            label: 'Filter $filter',
            child: Material(
              color: Colors.transparent,
              child: InkWell(
                borderRadius: BorderRadius.circular(28),
                onTap: () {
                  if (selectedFilter == filter) return;
                  onSelectFilter(filter);
                },
                child: AnimatedContainer(
                  duration: const Duration(milliseconds: 220),
                  curve: Curves.easeOutCubic,
                  alignment: Alignment.center,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 18,
                    vertical: 10,
                  ),
                  decoration: BoxDecoration(
                    color: selected
                        ? DashboardColors.mistBlue
                        : Colors.white.withValues(alpha: 0.58),
                    borderRadius: BorderRadius.circular(28),
                    border: Border.all(
                      color: selected
                          ? DashboardColors.mistBlue
                          : Colors.white.withValues(alpha: 0.96),
                      width: 1.1,
                    ),
                    boxShadow: selected
                        ? [
                            BoxShadow(
                              color: DashboardColors.mistBlue.withValues(
                                alpha: 0.13,
                              ),
                              blurRadius: 10,
                              offset: const Offset(0, 3),
                            ),
                          ]
                        : const [],
                  ),
                  child: Text(
                    filter,
                    maxLines: 1,
                    style: dashboardTextStyle(
                      color: selected
                          ? Colors.white
                          : DashboardColors.darkBlue,
                      size: 10,
                      weight: selected ? FontWeight.w800 : FontWeight.w700,
                    ),
                  ),
                ),
              ),
            ),
          );
        },
      ),
    );
  }
}

/// Tombol pemicu sheet filter layanan lanjutan beserta chip filter aktif.
class AdvancedFilterControl extends StatelessWidget {
  const AdvancedFilterControl({
    super.key,
    required this.selectedAdvancedFilters,
    required this.onOpenSheet,
    required this.onRemoveFilter,
  });

  final Set<String> selectedAdvancedFilters;
  final VoidCallback onOpenSheet;
  final ValueChanged<String> onRemoveFilter;

  @override
  Widget build(BuildContext context) {
    final count = selectedAdvancedFilters.length;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Material(
          color: Colors.transparent,
          child: InkWell(
            onTap: onOpenSheet,
            borderRadius: BorderRadius.circular(16),
            child: GlassSurface(
              padding: 12,
              radius: 16,
              opacity: 0.50,
              child: Row(
                children: [
                  Container(
                    width: 34,
                    height: 34,
                    decoration: BoxDecoration(
                      color: DashboardColors.iceBlue.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(11),
                    ),
                    child: const Icon(
                      Icons.tune_rounded,
                      color: DashboardColors.mistBlue,
                      size: 18,
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          'Pilih Layanan & Fasilitas',
                          style: dashboardTextStyle(
                            color: DashboardColors.darkBlue,
                            size: 10,
                            weight: FontWeight.w800,
                          ),
                        ),
                        Text(
                          'Pilih kebutuhan layanan kesehatan yang tersedia',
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
                  const Icon(
                    Icons.chevron_right_rounded,
                    color: DashboardColors.secondaryText,
                  ),
                ],
              ),
            ),
          ),
        ),
        if (count > 0) ...[
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: selectedAdvancedFilters.map((key) {
              return InkWell(
                onTap: () => onRemoveFilter(key),
                borderRadius: BorderRadius.circular(20),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 6,
                  ),
                  decoration: BoxDecoration(
                    color: DashboardColors.mistBlue.withValues(alpha: 0.10),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(
                      color: DashboardColors.mistBlue.withValues(alpha: 0.15),
                    ),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        FacilityFilterHelper.advancedFilterLabel(key),
                        style: dashboardTextStyle(
                          color: DashboardColors.mistBlue,
                          size: 8,
                          weight: FontWeight.w800,
                        ),
                      ),
                      const SizedBox(width: 4),
                      const Icon(
                        Icons.close_rounded,
                        size: 12,
                        color: DashboardColors.mistBlue,
                      ),
                    ],
                  ),
                ),
              );
            }).toList(),
          ),
        ],
      ],
    );
  }
}

/// Menampilkan modal bottom sheet filter layanan dan spesialisasi fasilitas.
Future<void> showAdvancedFacilityFilterSheet({
  required BuildContext context,
  required List<Map<String, dynamic>> facilities,
  required Set<String> selectedFilters,
  required ValueChanged<Set<String>> onApply,
}) {
  final temporarySelection = Set<String>.from(selectedFilters);

  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.transparent,
    barrierColor: DashboardColors.darkBlue.withValues(alpha: 0.32),
    builder: (sheetContext) {
      return StatefulBuilder(
        builder: (context, setSheetState) {
          final availableOptions =
              FacilityFilterHelper.availableAdvancedFilterOptions(facilities);
          final selectedCount = temporarySelection.length;

          return FractionallySizedBox(
            heightFactor: 0.88,
            child: Container(
              margin: const EdgeInsets.fromLTRB(10, 16, 10, 10),
              decoration: BoxDecoration(
                color: const Color(0xFFF5FBFE),
                borderRadius: const BorderRadius.vertical(
                  top: Radius.circular(28),
                  bottom: Radius.circular(24),
                ),
                border: Border.all(
                  color: Colors.white.withValues(alpha: 0.96),
                  width: 1.3,
                ),
                boxShadow: [
                  BoxShadow(
                    color: DashboardColors.darkBlue.withValues(alpha: 0.12),
                    blurRadius: 28,
                    offset: const Offset(0, -5),
                  ),
                ],
              ),
              child: SafeArea(
                top: false,
                child: Column(
                  children: [
                    const SizedBox(height: 9),
                    Container(
                      width: 42,
                      height: 4,
                      decoration: BoxDecoration(
                        color: DashboardColors.mistBlue.withValues(alpha: 0.22),
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(20, 16, 16, 12),
                      child: Row(
                        children: [
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  'Pilih Layanan & Fasilitas',
                                  style: GoogleFonts.epilogue(
                                    color: DashboardColors.darkBlue,
                                    fontSize: 19,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                                const SizedBox(height: 4),
                                Text(
                                  'Pilih satu atau beberapa layanan yang ingin dicari.',
                                  style: dashboardTextStyle(
                                    color: DashboardColors.secondaryText,
                                    size: 9,
                                  ),
                                ),
                              ],
                            ),
                          ),
                          IconButton(
                            tooltip: 'Tutup filter',
                            onPressed: () => Navigator.pop(sheetContext),
                            icon: const Icon(Icons.close_rounded),
                            color: DashboardColors.secondaryText,
                          ),
                        ],
                      ),
                    ),
                    Expanded(
                      child: ListView(
                        padding: const EdgeInsets.fromLTRB(18, 2, 18, 16),
                        children: [
                          for (final group in advancedFilterGroupOrder) ...[
                            _AdvancedFilterGroupHeader(title: group),
                            const SizedBox(height: 8),
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                for (final option
                                    in advancedFilterCatalog[group] ??
                                        const <String>[])
                                  _AdvancedFilterOptionChip(
                                    group: group,
                                    option: option,
                                    selected: temporarySelection.contains(
                                      FacilityFilterHelper.advancedFilterKey(
                                        group,
                                        option,
                                      ),
                                    ),
                                    enabled:
                                        (availableOptions[group] ?? <String>{})
                                            .contains(option) ||
                                        temporarySelection.contains(
                                          FacilityFilterHelper.advancedFilterKey(
                                            group,
                                            option,
                                          ),
                                        ),
                                    onTap: () {
                                      final key =
                                          FacilityFilterHelper.advancedFilterKey(
                                            group,
                                            option,
                                          );
                                      setSheetState(() {
                                        if (!temporarySelection.add(key)) {
                                          temporarySelection.remove(key);
                                        }
                                      });
                                    },
                                  ),
                              ],
                            ),
                            const SizedBox(height: 18),
                          ],
                          GlassSurface(
                            padding: 12,
                            radius: 15,
                            opacity: 0.30,
                            child: Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                const Icon(
                                  Icons.info_outline_rounded,
                                  color: DashboardColors.mistBlue,
                                  size: 17,
                                ),
                                const SizedBox(width: 8),
                                Expanded(
                                  child: Text(
                                    'Semua jenis layanan ditampilkan sebagai pilihan. Opsi yang berwarna redup belum memiliki data fasilitas yang cocok dan belum dapat dipilih. Opsi aktif akan menyaring daftar serta penanda peta.',
                                    style: dashboardTextStyle(
                                      color: DashboardColors.secondaryText,
                                      size: 8,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                    Padding(
                      padding: const EdgeInsets.fromLTRB(18, 10, 18, 16),
                      child: Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () {
                                setSheetState(temporarySelection.clear);
                              },
                              style: OutlinedButton.styleFrom(
                                foregroundColor: DashboardColors.mistBlue,
                                side: BorderSide(
                                  color: DashboardColors.mistBlue.withValues(
                                    alpha: 0.28,
                                  ),
                                ),
                                padding: const EdgeInsets.symmetric(
                                  vertical: 13,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(15),
                                ),
                              ),
                              child: Text(
                                'Atur Ulang',
                                style: dashboardTextStyle(
                                  color: DashboardColors.mistBlue,
                                  size: 10,
                                  weight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            flex: 2,
                            child: ElevatedButton(
                              onPressed: () {
                                Navigator.pop(sheetContext);
                                onApply(temporarySelection);
                              },
                              style: ElevatedButton.styleFrom(
                                backgroundColor: DashboardColors.mistBlue,
                                foregroundColor: Colors.white,
                                elevation: 0,
                                padding: const EdgeInsets.symmetric(
                                  vertical: 13,
                                ),
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(15),
                                ),
                              ),
                              child: Text(
                                'Terapkan Filter ($selectedCount)',
                                style: dashboardTextStyle(
                                  color: Colors.white,
                                  size: 10,
                                  weight: FontWeight.w800,
                                ),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          );
        },
      );
    },
  );
}

class _AdvancedFilterGroupHeader extends StatelessWidget {
  const _AdvancedFilterGroupHeader({required this.title});

  final String title;

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Container(
          width: 34,
          height: 34,
          decoration: BoxDecoration(
            color: DashboardColors.iceBlue.withValues(alpha: 0.17),
            borderRadius: BorderRadius.circular(11),
          ),
          child: Icon(
            advancedFilterGroupIcons[title] ?? Icons.tune_rounded,
            color: DashboardColors.mistBlue,
            size: 18,
          ),
        ),
        const SizedBox(width: 9),
        Expanded(
          child: Text(
            title,
            style: dashboardTextStyle(
              color: DashboardColors.darkBlue,
              size: 11,
              weight: FontWeight.w800,
            ),
          ),
        ),
      ],
    );
  }
}

class _AdvancedFilterOptionChip extends StatelessWidget {
  const _AdvancedFilterOptionChip({
    required this.group,
    required this.option,
    required this.selected,
    required this.enabled,
    required this.onTap,
  });

  final String group;
  final String option;
  final bool selected;
  final bool enabled;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Semantics(
      button: enabled,
      enabled: enabled,
      selected: selected,
      label: '$group: $option${enabled ? '' : ', data belum tersedia'}',
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          onTap: enabled ? onTap : null,
          borderRadius: BorderRadius.circular(22),
          child: AnimatedContainer(
            duration: const Duration(milliseconds: 180),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
            decoration: BoxDecoration(
              color: selected
                  ? DashboardColors.mistBlue
                  : enabled
                  ? Colors.white.withValues(alpha: 0.70)
                  : const Color(0xFFEAF1F5),
              borderRadius: BorderRadius.circular(22),
              border: Border.all(
                color: selected
                    ? DashboardColors.mistBlue
                    : enabled
                    ? Colors.white.withValues(alpha: 0.95)
                    : const Color(0xFFDCE7ED),
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  selected ? Icons.check_circle_rounded : Icons.circle_outlined,
                  color: selected
                      ? Colors.white
                      : enabled
                      ? DashboardColors.secondaryText
                      : const Color(0xFFB5C4CC),
                  size: 15,
                ),
                const SizedBox(width: 6),
                Text(
                  option,
                  style: dashboardTextStyle(
                    color: selected
                        ? Colors.white
                        : enabled
                        ? DashboardColors.darkBlue
                        : const Color(0xFF9AABB5),
                    size: 9,
                    weight: FontWeight.w700,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
