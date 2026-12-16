import 'package:material_ui/material_ui.dart';

/// Kumpulan formatter tanggal, status rujukan, dokumen, antrean, dan notifikasi.
class PortalFormatters {
  PortalFormatters._();

  static String formatPortalDate(dynamic value, {bool includeTime = false}) {
    if (value == null || value.toString().trim().isEmpty) return '-';
    final date = DateTime.tryParse(value.toString());
    if (date == null) return value.toString();

    final local = date.toLocal();
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    final day = local.day.toString().padLeft(2, '0');
    final month = months[local.month - 1];
    final dateText = '$day $month ${local.year}';
    if (!includeTime) return dateText;

    final hour = local.hour.toString().padLeft(2, '0');
    final minute = local.minute.toString().padLeft(2, '0');
    return '$dateText, $hour:$minute';
  }

  static String formatNotificationTime(dynamic value) {
    if (value == null) return '-';

    final date = DateTime.tryParse(value.toString());
    if (date == null) return '-';

    final localDate = date.toLocal();
    final difference = DateTime.now().difference(localDate);

    if (difference.inSeconds < 60) return 'Baru saja';
    if (difference.inMinutes < 60) {
      return '${difference.inMinutes} menit yang lalu';
    }
    if (difference.inHours < 24) {
      return '${difference.inHours} jam yang lalu';
    }
    if (difference.inDays < 7) {
      return '${difference.inDays} hari yang lalu';
    }

    return '${localDate.day.toString().padLeft(2, '0')}/'
        '${localDate.month.toString().padLeft(2, '0')}/'
        '${localDate.year}';
  }

  static Map<String, dynamic> mapApiNotification(Map<String, dynamic> raw) {
    final type = raw['type']?.toString() ?? 'info';
    final title = raw['title']?.toString() ?? 'Pemberitahuan';
    final message = raw['message']?.toString() ?? '';
    final searchableText = '$title $message'.toLowerCase();

    IconData icon;
    Color color;

    switch (type) {
      case 'success':
        icon = Icons.check_circle_outline_rounded;
        color = const Color(0xFF2BA9B7);
        break;
      case 'warning':
        icon = Icons.warning_amber_rounded;
        color = const Color(0xFFE7A543);
        break;
      case 'error':
        icon = Icons.error_outline_rounded;
        color = const Color(0xFFBC5555);
        break;
      default:
        icon = Icons.notifications_active_outlined;
        color = const Color(0xFF3B91B8);
    }

    final referral = raw['referral'];
    late String category;
    late int tab;

    if (referral is Map || searchableText.contains('rujukan')) {
      category = 'Rujukan';
      tab = 2;
    } else if (searchableText.contains('dokumen')) {
      category = 'Dokumen';
      tab = 3;
    } else if (searchableText.contains('jadwal') ||
        searchableText.contains('antrean')) {
      category = 'Jadwal';
      tab = 0;
    } else if (searchableText.contains('profil') ||
        searchableText.contains('akun')) {
      category = 'Akun';
      tab = 4;
    } else {
      category = 'Informasi';
      tab = 0;
    }

    final timestamp = raw['sent_at'] ?? raw['created_at'];

    return {
      'id': raw['id'],
      'title': title,
      'message': message,
      'time': formatNotificationTime(timestamp),
      'category': category,
      'icon': icon,
      'color': color,
      'read': raw['is_read'] == true,
      'tab': tab,
    };
  }

  static String referralStatusLabel(String status) {
    switch (status) {
      case 'pending':
        return 'Menunggu';
      case 'under_review':
        return 'Sedang ditinjau';
      case 'accepted':
        return 'Diterima';
      case 'rejected':
        return 'Ditolak';
      case 'scheduled':
        return 'Terjadwal';
      case 'completed':
        return 'Selesai';
      case 'cancelled':
        return 'Dibatalkan';
      default:
        return status.replaceAll('_', ' ');
    }
  }

  static String documentStatusLabel(String status) {
    switch (status) {
      case 'verified':
        return 'Terverifikasi';
      case 'rejected':
        return 'Perlu perbaikan';
      case 'pending':
        return 'Menunggu';
      default:
        return status.replaceAll('_', ' ');
    }
  }

  static String documentCategoryLabel(String category) {
    switch (category) {
      case 'identity':
        return 'Identitas pasien';
      case 'insurance':
        return 'Kepesertaan BPJS / asuransi';
      case 'medical_record':
        return 'Rekam medis';
      case 'referral_letter':
        return 'Surat rujukan';
      case 'examination_result':
        return 'Hasil pemeriksaan';
      case 'supporting':
        return 'Dokumen pendukung';
      case 'other':
        return 'Dokumen lainnya';
      default:
        return category.replaceAll('_', ' ');
    }
  }

  static Map<String, dynamic> queueMap(dynamic value) {
    if (value is Map) {
      return Map<String, dynamic>.from(value);
    }
    return <String, dynamic>{};
  }

  static String queueText(List<dynamic> values) {
    for (final value in values) {
      if (value == null || value is Map || value is List) continue;
      final text = value.toString().trim();
      if (text.isNotEmpty && text.toLowerCase() != 'null') {
        return text;
      }
    }
    return '';
  }

  static String queueScheduleLabel(Map<String, dynamic> schedule) {
    final rawDate = queueText([
      schedule['schedule_date'],
      schedule['scheduled_date'],
      schedule['date'],
    ]);

    final rawStart = _queueTime(queueText([schedule['start_time']]));
    final rawEnd = _queueTime(queueText([schedule['end_time']]));

    if (rawDate.isEmpty) {
      return 'Jadwal belum tersedia';
    }

    final date = formatPortalDate(rawDate);
    if (rawStart.isEmpty) return date;

    final time = rawEnd.isEmpty ? rawStart : '$rawStart - $rawEnd';
    return '$date • $time';
  }

  static String _queueTime(String value) {
    if (value.isEmpty) return '';
    if (value.length >= 5 && value.substring(0, 5).contains(':')) {
      return value.substring(0, 5);
    }
    return value;
  }

  static String queueStatusLabel(String status) {
    switch (status) {
      case 'waiting':
      case 'pending':
        return 'Menunggu';
      case 'called':
        return 'Dipanggil';
      case 'serving':
        return 'Sedang dilayani';
      case 'completed':
        return 'Selesai';
      case 'cancelled':
      case 'canceled':
        return 'Dibatalkan';
      default:
        return status.isEmpty
            ? 'Status tidak tersedia'
            : status.replaceAll('_', ' ');
    }
  }
}
