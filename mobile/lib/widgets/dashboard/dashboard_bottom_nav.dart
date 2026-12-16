import 'dart:ui';

import 'package:material_ui/material_ui.dart';

import '../common/dashboard_primitives.dart';

/// Navigasi bawah bergaya floating glass untuk 5 tab utama dashboard.
class DashboardBottomNav extends StatelessWidget {
  const DashboardBottomNav({
    super.key,
    required this.selectedIndex,
    required this.onSelectTab,
  });

  final int selectedIndex;
  final ValueChanged<int> onSelectTab;

  static const _items = [
    (Icons.home_rounded, 'Beranda'),
    (Icons.local_hospital_rounded, 'Faskes'),
    (Icons.confirmation_number_rounded, 'Rujukan'),
    (Icons.folder_rounded, 'Dokumen'),
    (Icons.person_rounded, 'Akun'),
  ];

  @override
  Widget build(BuildContext context) {
    return SafeArea(
      top: false,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 14),
        child: ClipRRect(
          borderRadius: BorderRadius.circular(40),
          child: BackdropFilter(
            filter: ImageFilter.blur(sigmaX: 20, sigmaY: 20),
            child: Container(
              height: 68,
              padding: const EdgeInsets.symmetric(horizontal: 12),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.43),
                borderRadius: BorderRadius.circular(40),
                border: Border.all(
                  color: Colors.white.withValues(alpha: 0.9),
                  width: 1.4,
                ),
                boxShadow: [
                  BoxShadow(
                    color: DashboardColors.mistBlue.withValues(alpha: 0.10),
                    blurRadius: 22,
                    spreadRadius: 1,
                    offset: const Offset(0, 7),
                  ),
                ],
              ),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: List.generate(_items.length, (index) {
                  final selected = index == selectedIndex;
                  final item = _items[index];

                  return Expanded(
                    child: InkWell(
                      onTap: () => onSelectTab(index),
                      borderRadius: BorderRadius.circular(30),
                      child: Center(
                        child: AnimatedContainer(
                          duration: const Duration(milliseconds: 250),
                          curve: Curves.easeInOut,
                          width: selected ? 43 : 37,
                          height: selected ? 43 : 37,
                          decoration: BoxDecoration(
                            color: selected
                                ? DashboardColors.iceBlue
                                : Colors.transparent,
                            shape: BoxShape.circle,
                            boxShadow: selected
                                ? [
                                    BoxShadow(
                                      color: DashboardColors.iceBlue.withValues(
                                        alpha: 0.32,
                                      ),
                                      blurRadius: 13,
                                      offset: const Offset(0, 4),
                                    ),
                                  ]
                                : [],
                          ),
                          child: Icon(
                            item.$1,
                            color: selected
                                ? Colors.white
                                : const Color(0xFF7899A8),
                            size: 21,
                          ),
                        ),
                      ),
                    ),
                  );
                }),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
