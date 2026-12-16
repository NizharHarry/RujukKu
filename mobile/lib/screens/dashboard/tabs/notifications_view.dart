import 'package:google_fonts/google_fonts.dart';
import 'package:material_ui/material_ui.dart';

import '../../../widgets/common/dashboard_primitives.dart';

/// Halaman daftar notifikasi pasien dengan filter baca & tandai dibaca.
class NotificationsView extends StatelessWidget {
  const NotificationsView({
    super.key,
    required this.notifications,
    required this.unreadNotificationCount,
    required this.notificationFilter,
    required this.onClose,
    required this.onMarkAllRead,
    required this.onSelectFilter,
    required this.onTapNotification,
    required this.onOpenSettings,
  });

  final List<Map<String, dynamic>> notifications;
  final int unreadNotificationCount;
  final String notificationFilter;
  final VoidCallback onClose;
  final VoidCallback onMarkAllRead;
  final ValueChanged<String> onSelectFilter;
  final ValueChanged<Map<String, dynamic>> onTapNotification;
  final VoidCallback onOpenSettings;

  @override
  Widget build(BuildContext context) {
    final visibleNotifications = notifications.where((item) {
      if (notificationFilter == 'Belum dibaca') return item['read'] != true;
      return true;
    }).toList();

    return DashboardScrollPage(
      children: [
        Row(
          children: [
            GlassIconButton(
              radius: 14,
              child: InkWell(
                onTap: onClose,
                child: const SizedBox(
                  width: 42,
                  height: 42,
                  child: Icon(
                    Icons.arrow_back_rounded,
                    color: DashboardColors.mistBlue,
                    size: 20,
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
                    'Notifikasi',
                    style: GoogleFonts.epilogue(
                      color: DashboardColors.darkBlue,
                      fontSize: 20,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  Text(
                    'Informasi terbaru seputar layanan RujukKu',
                    style: dashboardTextStyle(
                      color: DashboardColors.secondaryText,
                      size: 9,
                    ),
                  ),
                ],
              ),
            ),
            if (unreadNotificationCount > 0)
              TextButton(
                onPressed: onMarkAllRead,
                child: Text(
                  'Baca semua',
                  style: dashboardTextStyle(
                    color: DashboardColors.mistBlue,
                    size: 9,
                    weight: FontWeight.w800,
                  ),
                ),
              ),
          ],
        ),
        const SizedBox(height: 20),
        GlassSurface(
          padding: 15,
          radius: 20,
          child: Row(
            children: [
              Container(
                width: 47,
                height: 47,
                decoration: BoxDecoration(
                  color: DashboardColors.iceBlue.withValues(alpha: 0.18),
                  borderRadius: BorderRadius.circular(15),
                ),
                child: const Icon(
                  Icons.notifications_active_rounded,
                  color: DashboardColors.mistBlue,
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Pemberitahuan Anda',
                      style: dashboardTextStyle(
                        size: 11,
                        weight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 3),
                    Text(
                      unreadNotificationCount == 0
                          ? 'Semua notifikasi sudah dibaca.'
                          : 'Anda memiliki $unreadNotificationCount notifikasi yang belum dibaca.',
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 9,
                      ),
                    ),
                  ],
                ),
              ),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 11,
                  vertical: 7,
                ),
                decoration: BoxDecoration(
                  color: const Color(0xFFE3F7F5),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  '$unreadNotificationCount baru',
                  style: dashboardTextStyle(
                    color: const Color(0xFF218A83),
                    size: 9,
                    weight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 19),
        Row(
          children: [
            _NotificationFilterChip(
              label: 'Semua',
              selected: notificationFilter == 'Semua',
              onTap: () => onSelectFilter('Semua'),
            ),
            const SizedBox(width: 8),
            _NotificationFilterChip(
              label: 'Belum dibaca',
              selected: notificationFilter == 'Belum dibaca',
              onTap: () => onSelectFilter('Belum dibaca'),
            ),
            const Spacer(),
            Text(
              '${visibleNotifications.length} notifikasi',
              style: dashboardTextStyle(
                color: DashboardColors.secondaryText,
                size: 8,
              ),
            ),
          ],
        ),
        const SizedBox(height: 13),
        AnimatedSwitcher(
          duration: const Duration(milliseconds: 220),
          switchInCurve: Curves.easeOut,
          switchOutCurve: Curves.easeIn,
          child: visibleNotifications.isEmpty
              ? const _EmptyNotificationState()
              : Column(
                  key: ValueKey<String>(notificationFilter),
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const DashboardSectionTitle('Terbaru'),
                    const SizedBox(height: 9),
                    ...visibleNotifications.map(
                      (item) => _NotificationCard(
                        notification: item,
                        onTap: () => onTapNotification(item),
                      ),
                    ),
                  ],
                ),
        ),
        const SizedBox(height: 16),
        GlassSurface(
          padding: 13,
          radius: 17,
          opacity: 0.38,
          child: Row(
            children: [
              const Icon(
                Icons.tune_rounded,
                color: DashboardColors.mistBlue,
                size: 18,
              ),
              const SizedBox(width: 9),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Atur preferensi notifikasi',
                      style: dashboardTextStyle(
                        size: 9,
                        weight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      'Kelola pemberitahuan dan pengingat jadwal.',
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 8,
                      ),
                    ),
                  ],
                ),
              ),
              TextButton(
                onPressed: onOpenSettings,
                child: Text(
                  'Pengaturan',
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
      ],
    );
  }
}

class _NotificationFilterChip extends StatelessWidget {
  const _NotificationFilterChip({
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      showCheckmark: false,
      onSelected: (_) => onTap(),
      backgroundColor: Colors.white.withValues(alpha: 0.52),
      selectedColor: DashboardColors.mistBlue,
      side: BorderSide(color: Colors.white.withValues(alpha: 0.9)),
      labelStyle: dashboardTextStyle(
        color: selected ? Colors.white : DashboardColors.darkBlue,
        size: 9,
        weight: FontWeight.w800,
      ),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(22)),
    );
  }
}

class _NotificationCard extends StatelessWidget {
  const _NotificationCard({
    required this.notification,
    required this.onTap,
  });

  final Map<String, dynamic> notification;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    final isUnread = notification['read'] != true;
    final accent = notification['color'] as Color;
    return Padding(
      padding: const EdgeInsets.only(bottom: 10),
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(19),
        child: GlassSurface(
          padding: 13,
          radius: 19,
          opacity: isUnread ? 0.58 : 0.38,
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: 43,
                height: 43,
                decoration: BoxDecoration(
                  color: accent.withValues(alpha: 0.13),
                  borderRadius: BorderRadius.circular(14),
                ),
                child: Icon(
                  notification['icon'] as IconData,
                  color: accent,
                  size: 21,
                ),
              ),
              const SizedBox(width: 11),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            notification['title'] as String,
                            style: dashboardTextStyle(
                              color: DashboardColors.darkBlue,
                              size: 10,
                              weight: FontWeight.w800,
                            ),
                          ),
                        ),
                        if (isUnread)
                          Container(
                            width: 8,
                            height: 8,
                            decoration: const BoxDecoration(
                              color: DashboardColors.iceBlue,
                              shape: BoxShape.circle,
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 5),
                    Text(
                      notification['message'] as String,
                      style: dashboardTextStyle(
                        color: DashboardColors.secondaryText,
                        size: 8,
                      ),
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Text(
                          notification['time'] as String,
                          style: dashboardTextStyle(
                            color: DashboardColors.secondaryText,
                            size: 7,
                          ),
                        ),
                        const Spacer(),
                        Text(
                          notification['category'] as String,
                          style: dashboardTextStyle(
                            color: accent,
                            size: 8,
                            weight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 4),
              const Icon(
                Icons.chevron_right_rounded,
                color: DashboardColors.secondaryText,
                size: 18,
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _EmptyNotificationState extends StatelessWidget {
  const _EmptyNotificationState();

  @override
  Widget build(BuildContext context) {
    return KeyedSubtree(
      key: const ValueKey<String>('empty-notifications'),
      child: GlassSurface(
        padding: 24,
        radius: 20,
        child: Center(
          child: Column(
            children: [
              Container(
                width: 58,
                height: 58,
                decoration: BoxDecoration(
                  color: DashboardColors.iceBlue.withValues(alpha: 0.16),
                  shape: BoxShape.circle,
                ),
                child: const Icon(
                  Icons.notifications_off_outlined,
                  color: DashboardColors.mistBlue,
                  size: 27,
                ),
              ),
              const SizedBox(height: 11),
              Text(
                'Tidak ada notifikasi',
                style: dashboardTextStyle(size: 11, weight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                'Belum ada pemberitahuan pada kategori ini.',
                textAlign: TextAlign.center,
                style: dashboardTextStyle(
                  color: DashboardColors.secondaryText,
                  size: 9,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
