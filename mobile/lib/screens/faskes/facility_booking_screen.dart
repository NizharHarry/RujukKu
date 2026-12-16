import 'package:material_ui/material_ui.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../services/patient_portal_service.dart';

class FacilityBookingScreen extends StatefulWidget {
  const FacilityBookingScreen({super.key, required this.facility});

  final Map<String, dynamic> facility;

  @override
  State<FacilityBookingScreen> createState() => _FacilityBookingScreenState();
}

class _FacilityBookingScreenState extends State<FacilityBookingScreen>
    with SingleTickerProviderStateMixin {
  static const Color mistBlue = Color(0xFF287FA5);
  static const Color iceBlue = Color(0xFF42C2DC);
  static const Color darkBlue = Color(0xFF174C69);
  static const Color secondaryText = Color(0xFF668BA0);

  final PatientPortalService _api = PatientPortalService();
  late final TabController _tabs;
  final List<Map<String, dynamic>> _services = [];
  final List<Map<String, dynamic>> _doctors = [];
  final List<Map<String, dynamic>> _queues = [];
  final List<Map<String, dynamic>> _referrals = [];
  final Map<int, List<Map<String, dynamic>>> _schedules = {};
  final Set<int> _loadingSchedules = {};
  final Set<int> _expandedServices = {};

  bool _loadingServices = true;
  bool _loadingQueues = true;
  bool _loadingDoctors = true;
  String? _serviceError;
  String? _queueError;
  int? _bookingScheduleId;
  int? _cancellingQueueId;

  int get _facilityId =>
      int.tryParse(
        (widget.facility['databaseFacilityId'] ?? widget.facility['id'])
            .toString(),
      ) ??
      0;

  String get _facilityName =>
      widget.facility['name']?.toString() ?? 'Fasilitas Kesehatan';

  @override
  void initState() {
    super.initState();
    _tabs = TabController(length: 2, vsync: this);
    _loadInitialData();
  }

  @override
  void dispose() {
    _tabs.dispose();
    super.dispose();
  }

  Future<void> _loadInitialData() async {
    await Future.wait([
      _loadServices(),
      _loadDoctors(),
      _loadQueues(),
      _loadReferrals(),
    ]);
  }

  Future<void> _loadServices() async {
    if (_facilityId <= 0) {
      setState(() {
        _loadingServices = false;
        _serviceError =
            'Fasilitas ini belum terhubung dengan katalog database RujukKu.';
      });
      return;
    }
    setState(() {
      _loadingServices = true;
      _serviceError = null;
    });
    try {
      final records = await _api.getServices(perPage: 100);
      final selected = records.where((item) {
        final facility = item['facility'];
        if (facility is! Map) {
          return false;
        }
        return int.tryParse(facility['id'].toString()) == _facilityId;
      }).toList();
      if (!mounted) {
        return;
      }
      setState(() {
        _services
          ..clear()
          ..addAll(selected);
        _loadingServices = false;
      });
    } catch (error) {
      if (!mounted) {
        return;
      }
      setState(() {
        _loadingServices = false;
        _serviceError = error.toString();
      });
    }
  }

  Future<void> _loadDoctors() async {
    if (_facilityId <= 0) {
      return;
    }
    setState(() => _loadingDoctors = true);
    try {
      final records = await _api.getDoctors(facilityId: _facilityId);
      if (!mounted) {
        return;
      }
      setState(() {
        _doctors
          ..clear()
          ..addAll(records);
        _loadingDoctors = false;
      });
    } catch (_) {
      if (!mounted) {
        return;
      }
      setState(() => _loadingDoctors = false);
    }
  }

  Future<void> _loadReferrals() async {
    try {
      final records = await _api.getMyReferrals(perPage: 100);
      if (!mounted) {
        return;
      }
      final eligible = records.where((item) {
        final status = item['status']?.toString();
        final destination = item['destination_facility'];
        final destinationId = destination is Map
            ? int.tryParse(destination['id'].toString())
            : null;
        return destinationId == _facilityId &&
            (status == 'accepted' || status == 'scheduled');
      }).toList();
      setState(() {
        _referrals
          ..clear()
          ..addAll(eligible);
      });
    } catch (_) {
      // Booking mandiri tetap tersedia meskipun riwayat rujukan gagal dimuat.
    }
  }

  Future<void> _loadQueues() async {
    setState(() {
      _loadingQueues = true;
      _queueError = null;
    });
    try {
      final records = await _api.getMyQueues(perPage: 100);
      if (!mounted) {
        return;
      }
      setState(() {
        _queues
          ..clear()
          ..addAll(records);
        _loadingQueues = false;
      });
    } catch (error) {
      if (!mounted) {
        return;
      }
      setState(() {
        _queueError = error.toString();
        _loadingQueues = false;
      });
    }
  }

  Future<void> _loadServiceSchedules(int serviceId) async {
    if (_schedules.containsKey(serviceId) ||
        _loadingSchedules.contains(serviceId)) {
      return;
    }
    setState(() => _loadingSchedules.add(serviceId));
    try {
      final today = DateTime.now();
      final dateFrom =
          '${today.year.toString().padLeft(4, '0')}-${today.month.toString().padLeft(2, '0')}-${today.day.toString().padLeft(2, '0')}';
      final records = await _api.getServiceSchedules(
        serviceId: serviceId,
        dateFrom: dateFrom,
        perPage: 100,
      );
      if (!mounted) {
        return;
      }
      setState(() => _schedules[serviceId] = records);
    } catch (error) {
      if (!mounted) {
        return;
      }
      _showMessage('Jadwal belum dapat dimuat: $error');
    } finally {
      if (mounted) {
        setState(() => _loadingSchedules.remove(serviceId));
      }
    }
  }

  Future<void> _toggleService(Map<String, dynamic> service) async {
    final id = int.tryParse(service['id'].toString());
    if (id == null) {
      return;
    }
    final willExpand = !_expandedServices.contains(id);
    setState(() {
      if (willExpand) {
        _expandedServices.add(id);
      } else {
        _expandedServices.remove(id);
      }
    });
    if (willExpand) {
      await _loadServiceSchedules(id);
    }
  }

  Future<void> _bookSchedule(Map<String, dynamic> schedule) async {
    final scheduleId = int.tryParse(schedule['id'].toString());
    if (scheduleId == null) {
      _showMessage('ID jadwal tidak valid.');
      return;
    }

    int? selectedReferralId;
    final notesController = TextEditingController();
    final shouldBook = await showDialog<bool>(
      context: context,
      builder: (dialogContext) {
        return StatefulBuilder(
          builder: (context, setDialogState) => AlertDialog(
            title: Text('Konfirmasi Antrean', style: _headingStyle(17)),
            content: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'Anda akan mengambil antrean di $_facilityName.',
                  style: _bodyStyle(),
                ),
                const SizedBox(height: 14),
                if (_referrals.isNotEmpty) ...[
                  Text(
                    'Hubungkan rujukan (opsional)',
                    style: _bodyStyle(weight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  DropdownButtonFormField<int?>(
                    initialValue: selectedReferralId,
                    isExpanded: true,
                    decoration: const InputDecoration(
                      border: OutlineInputBorder(),
                      isDense: true,
                    ),
                    items: [
                      const DropdownMenuItem<int?>(
                        value: null,
                        child: Text('Booking tanpa rujukan'),
                      ),
                      ..._referrals.map(
                        (referral) => DropdownMenuItem<int?>(
                          value: int.tryParse(referral['id'].toString()),
                          child: Text(
                            referral['code']?.toString() ??
                                'Rujukan #${referral['id']}',
                          ),
                        ),
                      ),
                    ],
                    onChanged: (value) =>
                        setDialogState(() => selectedReferralId = value),
                  ),
                  const SizedBox(height: 12),
                ],
                TextField(
                  controller: notesController,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Catatan (opsional)',
                    border: OutlineInputBorder(),
                  ),
                ),
              ],
            ),
            actions: [
              TextButton(
                onPressed: () => Navigator.pop(dialogContext, false),
                child: const Text('Batal'),
              ),
              FilledButton(
                onPressed: () => Navigator.pop(dialogContext, true),
                child: const Text('Ambil Antrean'),
              ),
            ],
          ),
        );
      },
    );

    if (shouldBook != true) {
      notesController.dispose();
      return;
    }

    setState(() => _bookingScheduleId = scheduleId);
    try {
      final booked = await _api.createQueueBooking(
        serviceScheduleId: scheduleId,
        referralId: selectedReferralId,
        notes: notesController.text,
      );
      if (!mounted) {
        return;
      }
      final bookingCode = booked['booking_code']?.toString() ?? '-';
      final queueNumber = booked['queue_number']?.toString() ?? '-';
      _showMessage(
        'Antrean berhasil dibuat. Nomor: $queueNumber • $bookingCode',
      );
      await _loadQueues();
      _tabs.animateTo(1);
    } catch (error) {
      if (mounted) {
        _showMessage('Booking gagal: $error');
      }
    } finally {
      notesController.dispose();
      if (mounted) {
        setState(() => _bookingScheduleId = null);
      }
    }
  }

  Future<void> _cancelQueue(Map<String, dynamic> queue) async {
    final id = int.tryParse(queue['id'].toString());
    if (id == null) {
      return;
    }
    final confirm = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('Batalkan antrean?', style: _headingStyle(17)),
        content: Text(
          'Antrean yang dibatalkan tidak dapat diaktifkan kembali.',
          style: _bodyStyle(),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: const Text('Kembali'),
          ),
          FilledButton.tonal(
            onPressed: () => Navigator.pop(context, true),
            child: const Text('Batalkan'),
          ),
        ],
      ),
    );
    if (confirm != true) {
      return;
    }
    setState(() => _cancellingQueueId = id);
    try {
      await _api.cancelMyQueue(id);
      await _loadQueues();
      if (mounted) {
        _showMessage('Antrean berhasil dibatalkan.');
      }
    } catch (error) {
      if (mounted) {
        _showMessage('Gagal membatalkan antrean: $error');
      }
    } finally {
      if (mounted) {
        setState(() => _cancellingQueueId = null);
      }
    }
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(content: Text(message), behavior: SnackBarBehavior.floating),
      );
  }

  TextStyle _headingStyle(double size) => GoogleFonts.manrope(
    color: darkBlue,
    fontSize: size,
    fontWeight: FontWeight.w800,
  );

  TextStyle _bodyStyle({
    FontWeight weight = FontWeight.w500,
    Color color = secondaryText,
  }) => GoogleFonts.manrope(color: color, fontSize: 12, fontWeight: weight);

  String _formatDate(dynamic value) {
    final date = DateTime.tryParse(value?.toString() ?? '');
    if (date == null) {
      return 'Tanggal belum tersedia';
    }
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
    return '${date.day.toString().padLeft(2, '0')} ${months[date.month - 1]} ${date.year}';
  }

  String _formatTime(dynamic value) {
    final raw = value?.toString() ?? '';
    return raw.length >= 5 ? raw.substring(0, 5) : 'Jam belum tersedia';
  }

  Widget _loadingState(String message) => Center(
    child: Padding(
      padding: const EdgeInsets.all(28),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const CircularProgressIndicator(color: iceBlue),
          const SizedBox(height: 12),
          Text(message, style: _bodyStyle(), textAlign: TextAlign.center),
        ],
      ),
    ),
  );

  Widget _emptyState(
    IconData icon,
    String title,
    String detail, {
    VoidCallback? onRetry,
  }) => Center(
    child: Padding(
      padding: const EdgeInsets.all(26),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(icon, size: 38, color: secondaryText),
          const SizedBox(height: 10),
          Text(title, style: _headingStyle(14), textAlign: TextAlign.center),
          const SizedBox(height: 5),
          Text(detail, style: _bodyStyle(), textAlign: TextAlign.center),
          if (onRetry != null)
            TextButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh),
              label: const Text('Coba lagi'),
            ),
        ],
      ),
    ),
  );

  Widget _servicesTab() {
    if (_loadingServices) {
      return _loadingState('Memuat layanan kesehatan...');
    }
    if (_serviceError != null) {
      return _emptyState(
        Icons.cloud_off,
        'Layanan belum dapat dimuat',
        _serviceError!,
        onRetry: _loadServices,
      );
    }
    if (_services.isEmpty) {
      return _emptyState(
        Icons.medical_services_outlined,
        'Belum ada layanan aktif',
        'Fasilitas ini belum memiliki layanan kesehatan yang tersedia di database.',
      );
    }

    return RefreshIndicator(
      onRefresh: () async {
        _schedules.clear();
        await _loadServices();
        await _loadDoctors();
      },
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: [
          _sectionCard(
            icon: Icons.local_hospital_outlined,
            title: 'Dokter terdaftar',
            subtitle: _loadingDoctors
                ? 'Memuat data dokter...'
                : (_doctors.isEmpty
                      ? 'Belum ada akun dokter yang terhubung ke fasilitas ini.'
                      : '${_doctors.length} dokter terhubung ke fasilitas.'),
            child: _doctors.isEmpty
                ? const SizedBox.shrink()
                : Wrap(
                    spacing: 8,
                    runSpacing: 8,
                    children: _doctors
                        .map(
                          (doctor) => Chip(
                            avatar: const Icon(Icons.person_outline, size: 17),
                            label: Text(doctor['name']?.toString() ?? 'Dokter'),
                          ),
                        )
                        .toList(),
                  ),
          ),
          const SizedBox(height: 12),
          ..._services.map(_serviceCard),
        ],
      ),
    );
  }

  Widget _sectionCard({
    required IconData icon,
    required String title,
    required String subtitle,
    required Widget child,
  }) {
    return Card(
      elevation: 0,
      color: Colors.white.withValues(alpha: 0.62),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: Colors.white.withValues(alpha: 0.95)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Icon(icon, color: mistBlue),
                const SizedBox(width: 9),
                Expanded(child: Text(title, style: _headingStyle(13))),
              ],
            ),
            const SizedBox(height: 4),
            Text(subtitle, style: _bodyStyle()),
            if (child is! SizedBox) ...[const SizedBox(height: 10), child],
          ],
        ),
      ),
    );
  }

  Widget _serviceCard(Map<String, dynamic> service) {
    final id = int.tryParse(service['id'].toString());
    if (id == null) {
      return const SizedBox.shrink();
    }
    final expanded = _expandedServices.contains(id);
    final schedules = _schedules[id] ?? const <Map<String, dynamic>>[];
    final loading = _loadingSchedules.contains(id);

    return Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 12),
      color: Colors.white.withValues(alpha: 0.68),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: Colors.white.withValues(alpha: 0.95)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Container(
                  width: 42,
                  height: 42,
                  decoration: BoxDecoration(
                    color: const Color(0xFFE5F5FA),
                    borderRadius: BorderRadius.circular(13),
                  ),
                  child: const Icon(
                    Icons.medical_services_outlined,
                    color: mistBlue,
                  ),
                ),
                const SizedBox(width: 11),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        service['name']?.toString() ?? 'Layanan Kesehatan',
                        style: _headingStyle(14),
                      ),
                      if ((service['specialty']?.toString() ?? '').isNotEmpty)
                        Text(
                          service['specialty'].toString(),
                          style: _bodyStyle(color: mistBlue),
                        ),
                      if ((service['description']?.toString() ?? '').isNotEmpty)
                        Text(
                          service['description'].toString(),
                          style: _bodyStyle(),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                const Icon(
                  Icons.people_outline,
                  size: 16,
                  color: secondaryText,
                ),
                const SizedBox(width: 5),
                Text(
                  'Kapasitas harian: ${service['daily_capacity'] ?? '-'}',
                  style: _bodyStyle(),
                ),
                const Spacer(),
                TextButton.icon(
                  onPressed: () => _toggleService(service),
                  icon: Icon(
                    expanded
                        ? Icons.expand_less
                        : Icons.calendar_month_outlined,
                    size: 17,
                  ),
                  label: Text(expanded ? 'Tutup jadwal' : 'Lihat jadwal'),
                ),
              ],
            ),
            if (expanded) ...[
              const Divider(height: 16),
              if (loading)
                const Center(
                  child: Padding(
                    padding: EdgeInsets.all(16),
                    child: CircularProgressIndicator(color: iceBlue),
                  ),
                )
              else if (schedules.isEmpty)
                Text(
                  'Belum ada jadwal terbuka untuk layanan ini.',
                  style: _bodyStyle(),
                )
              else
                ...schedules.map(_scheduleCard),
            ],
          ],
        ),
      ),
    );
  }

  Widget _scheduleCard(Map<String, dynamic> schedule) {
    final remaining =
        int.tryParse(schedule['remaining_capacity'].toString()) ?? 0;
    final doctor = schedule['doctor'];
    final doctorName = doctor is Map ? doctor['name']?.toString() : null;
    final busy = _bookingScheduleId == int.tryParse(schedule['id'].toString());
    return Container(
      margin: const EdgeInsets.only(bottom: 9),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF4FBFD),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: const Color(0xFFDDEFF5)),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Icon(
                Icons.calendar_today_outlined,
                size: 16,
                color: mistBlue,
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  _formatDate(schedule['schedule_date']),
                  style: _headingStyle(12),
                ),
              ),
              Text(
                '$remaining slot',
                style: _bodyStyle(
                  color: remaining > 0 ? const Color(0xFF168C79) : Colors.red,
                  weight: FontWeight.w800,
                ),
              ),
            ],
          ),
          const SizedBox(height: 7),
          Row(
            children: [
              const Icon(Icons.access_time, size: 16, color: secondaryText),
              const SizedBox(width: 7),
              Text(
                '${_formatTime(schedule['start_time'])} - ${_formatTime(schedule['end_time'])}',
                style: _bodyStyle(),
              ),
            ],
          ),
          const SizedBox(height: 5),
          Row(
            children: [
              const Icon(Icons.person_outline, size: 16, color: secondaryText),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  doctorName?.isNotEmpty == true
                      ? 'Dokter: $doctorName'
                      : 'Dokter belum ditetapkan oleh fasilitas',
                  style: _bodyStyle(),
                ),
              ),
            ],
          ),
          const SizedBox(height: 9),
          SizedBox(
            width: double.infinity,
            child: FilledButton.icon(
              onPressed: remaining <= 0 || busy
                  ? null
                  : () => _bookSchedule(schedule),
              icon: busy
                  ? const SizedBox(
                      width: 15,
                      height: 15,
                      child: CircularProgressIndicator(
                        strokeWidth: 2,
                        color: Colors.white,
                      ),
                    )
                  : const Icon(Icons.confirmation_number_outlined, size: 17),
              label: Text(busy ? 'Memproses...' : 'Ambil Antrean'),
              style: FilledButton.styleFrom(
                backgroundColor: mistBlue,
                foregroundColor: Colors.white,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _queuesTab() {
    if (_loadingQueues) {
      return _loadingState('Memuat antrean Anda...');
    }
    if (_queueError != null) {
      return _emptyState(
        Icons.cloud_off,
        'Antrean belum dapat dimuat',
        _queueError!,
        onRetry: _loadQueues,
      );
    }
    if (_queues.isEmpty) {
      return _emptyState(
        Icons.confirmation_number_outlined,
        'Belum ada antrean',
        'Booking yang berhasil dibuat akan tampil di sini.',
      );
    }

    return RefreshIndicator(
      onRefresh: _loadQueues,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 24),
        children: _queues.map(_queueCard).toList(),
      ),
    );
  }

  Widget _queueCard(Map<String, dynamic> queue) {
    final schedule = queue['service_schedule'] is Map
        ? Map<String, dynamic>.from(queue['service_schedule'])
        : <String, dynamic>{};
    final service = schedule['healthcare_service'] is Map
        ? Map<String, dynamic>.from(schedule['healthcare_service'])
        : <String, dynamic>{};
    final facility = schedule['facility'] is Map
        ? Map<String, dynamic>.from(schedule['facility'])
        : <String, dynamic>{};
    final status = queue['status']?.toString() ?? 'waiting';
    final waiting = status == 'waiting';
    final statusLabel = switch (status) {
      'waiting' => 'Menunggu',
      'called' => 'Dipanggil',
      'serving' => 'Sedang dilayani',
      'completed' => 'Selesai',
      'cancelled' => 'Dibatalkan',
      _ => status,
    };
    final id = int.tryParse(queue['id'].toString());
    return Card(
      elevation: 0,
      margin: const EdgeInsets.only(bottom: 11),
      color: Colors.white.withValues(alpha: 0.72),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(18),
        side: BorderSide(color: Colors.white.withValues(alpha: 0.95)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    facility['name']?.toString() ?? 'Fasilitas Kesehatan',
                    style: _headingStyle(13),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: waiting
                        ? const Color(0xFFFFF1D9)
                        : const Color(0xFFE4F6F2),
                    borderRadius: BorderRadius.circular(30),
                  ),
                  child: Text(
                    statusLabel,
                    style: _bodyStyle(
                      color: waiting
                          ? const Color(0xFF9B6A12)
                          : const Color(0xFF168C79),
                      weight: FontWeight.w800,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Container(
                  width: 62,
                  height: 62,
                  decoration: BoxDecoration(
                    color: const Color(0xFFE3F3FB),
                    borderRadius: BorderRadius.circular(14),
                  ),
                  child: Center(
                    child: Text(
                      queue['queue_number']?.toString() ?? '-',
                      style: _headingStyle(17),
                    ),
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        service['name']?.toString() ?? 'Layanan',
                        style: _headingStyle(12),
                      ),
                      Text(
                        '${_formatDate(schedule['schedule_date'])} • ${_formatTime(schedule['start_time'])}',
                        style: _bodyStyle(),
                      ),
                      Text(
                        'Kode: ${queue['booking_code'] ?? '-'}',
                        style: _bodyStyle(),
                      ),
                      if (schedule['doctor'] is Map)
                        Text(
                          'Dokter: ${(schedule['doctor'] as Map)['name']}',
                          style: _bodyStyle(),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            if (waiting && id != null)
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  onPressed: _cancellingQueueId == id
                      ? null
                      : () => _cancelQueue(queue),
                  icon: _cancellingQueueId == id
                      ? const SizedBox(
                          width: 14,
                          height: 14,
                          child: CircularProgressIndicator(strokeWidth: 2),
                        )
                      : const Icon(
                          Icons.cancel_outlined,
                          color: Colors.red,
                          size: 17,
                        ),
                  label: const Text(
                    'Batalkan antrean',
                    style: TextStyle(color: Colors.red),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFEAF8FC),
      appBar: AppBar(
        backgroundColor: const Color(0xFFEAF8FC),
        foregroundColor: darkBlue,
        elevation: 0,
        title: Text('Layanan & Antrean', style: _headingStyle(17)),
        bottom: TabBar(
          controller: _tabs,
          labelColor: mistBlue,
          unselectedLabelColor: secondaryText,
          indicatorColor: iceBlue,
          labelStyle: _bodyStyle(color: mistBlue, weight: FontWeight.w800),
          tabs: const [
            Tab(
              text: 'Layanan & Jadwal',
              icon: Icon(Icons.medical_services_outlined),
            ),
            Tab(
              text: 'Antrean Saya',
              icon: Icon(Icons.confirmation_number_outlined),
            ),
          ],
        ),
      ),
      body: Column(
        children: [
          Container(
            width: double.infinity,
            margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
            padding: const EdgeInsets.all(13),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.72),
              borderRadius: BorderRadius.circular(16),
              border: Border.all(color: Colors.white),
            ),
            child: Row(
              children: [
                const Icon(Icons.local_hospital_outlined, color: mistBlue),
                const SizedBox(width: 9),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(_facilityName, style: _headingStyle(13)),
                      Text(
                        widget.facility['address']?.toString() ??
                            'Alamat belum tersedia',
                        style: _bodyStyle(),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
          Expanded(
            child: TabBarView(
              controller: _tabs,
              children: [_servicesTab(), _queuesTab()],
            ),
          ),
        ],
      ),
    );
  }
}
