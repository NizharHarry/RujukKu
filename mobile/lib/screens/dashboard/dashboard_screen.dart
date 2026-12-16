import 'dart:async';

import 'package:file_picker/file_picker.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:latlong2/latlong.dart';
import 'package:material_ui/material_ui.dart';

import '../../data/surabaya_facilities_catalog.dart';
import '../../services/auth_service.dart';
import '../../services/notification_service.dart';
import '../../services/osm_facility_service.dart';
import '../../services/patient_portal_service.dart';
import '../../utils/facility_filter_helper.dart';
import '../../utils/portal_formatters.dart';
import '../../widgets/background/aqua_bubble_background.dart';
import '../../widgets/common/dashboard_primitives.dart';
import '../../widgets/dashboard/dashboard_bottom_nav.dart';
import '../../widgets/dashboard/faskes_filter_chips.dart';
import 'tabs/account_tab.dart';
import 'tabs/documents_tab.dart';
import 'tabs/faskes_tab.dart';
import 'tabs/home_tab.dart';
import 'tabs/notifications_view.dart';
import 'tabs/referrals_tab.dart';

class DashboardScreen extends StatefulWidget {
  const DashboardScreen({super.key, required this.onLogout});

  final VoidCallback onLogout;

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen>
    with TickerProviderStateMixin, WidgetsBindingObserver {
  // Sinkronisasi berkala agar status rujukan, antrean, dokumen, dan
  // notifikasi dari dashboard faskes tampil hampir seketika.
  static const Duration _liveSyncInterval = Duration(seconds: 15);
  Timer? _liveSyncTimer;
  bool _liveSyncRunning = false;

  final TextEditingController _searchController = TextEditingController();
  final MapController _mapController = MapController();
  late final AnimationController _bubbleController;

  // API & map services.
  final AuthService _authService = AuthService();
  final NotificationService _notificationService = NotificationService();
  final PatientPortalService _patientPortalService = PatientPortalService();
  final OsmFacilityService _osmFacilityService = OsmFacilityService();

  // Data pasien dari API Laravel.
  final List<Map<String, dynamic>> _patientReferrals = [];
  final List<Map<String, dynamic>> _patientQueues = [];
  final List<Map<String, dynamic>> _patientDocuments = [];
  bool _referralsLoading = true;
  bool _queuesLoading = true;
  bool _documentsLoading = true;
  String? _referralsError;
  String? _queuesError;
  String? _documentsError;

  int _serverUnreadCount = 0;
  bool _notificationsLoaded = false;
  final List<Map<String, dynamic>> _notificationItems = [];

  // Status katalog fasilitas lokal, DB RujukKu, dan OpenStreetMap.
  late final List<Map<String, dynamic>> _facilities =
      createSurabayaFacilitiesCatalog();
  bool _osmLoading = false;
  bool _osmFacilitiesLoaded = false;
  bool _osmLoadFailed = false;
  bool _mapReady = false;
  String? _osmLoadError;
  bool _databaseFacilitiesLoading = false;
  bool _databaseFacilitiesLoaded = false;

  // Navigasi & filter state.
  int _selectedNavigation = 0;
  String _selectedFilter = 'Semua';
  final Set<String> _selectedAdvancedFilters = <String>{};
  int _visibleFacilityCount = 12;
  Map<String, dynamic>? _selectedMapFacility;
  Map<String, dynamic>? _selectedFacilityDetails;
  bool _notificationsEnabled = true;
  bool _reminderEnabled = true;
  bool _showNotificationsPage = false;
  String _notificationFilter = 'Semua';

  // Profil pengguna.
  String _profileName = 'Memuat profil...';
  String _profileBirthDate = '';
  String _profileGender = '';
  String _profilePhone = '';
  String _profileAddress = '';
  int? _patientId;
  bool _documentUploadInProgress = false;
  int? _deletingDocumentId;

  @override
  void initState() {
    super.initState();

    _bubbleController = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 28),
    )..repeat();

    WidgetsBinding.instance.addObserver(this);

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) {
        _loadRemoteDashboard();
      }
    });

    _liveSyncTimer = Timer.periodic(
      _liveSyncInterval,
      (_) => _syncLiveData(),
    );
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _syncLiveData();
    }
  }

  /// Muat ulang data pasien tanpa indikator loading. Jika ada notifikasi
  /// baru (mis. rujukan diterima/dijadwalkan), tampilkan pemberitahuan.
  Future<void> _syncLiveData() async {
    if (!mounted || _liveSyncRunning) return;
    _liveSyncRunning = true;

    final previousUnread = _serverUnreadCount;

    try {
      await Future.wait([
        _loadRemoteNotifications(silent: true),
        _loadRemotePatientReferrals(silent: true),
        _loadRemotePatientQueues(silent: true),
        _loadRemotePatientDocuments(silent: true),
      ]);

      if (mounted &&
          _notificationsLoaded &&
          _serverUnreadCount > previousUnread &&
          _notificationItems.isNotEmpty) {
        final latest = _notificationItems.first;
        _showMessage(
          '${latest['title'] ?? 'Pembaruan'}: ${latest['message'] ?? ''}',
        );
      }
    } finally {
      _liveSyncRunning = false;
    }
  }

  @override
  void dispose() {
    _liveSyncTimer?.cancel();
    WidgetsBinding.instance.removeObserver(this);
    _searchController.dispose();
    _bubbleController.dispose();
    _mapController.dispose();
    super.dispose();
  }

  // =========================================================
  // REMOTE DATA LOADERS
  // =========================================================

  Future<void> _loadRemoteDashboard() async {
    await _loadCurrentProfile();
    await Future.wait([
      _loadRemoteNotifications(),
      _loadRemotePatientReferrals(),
      _loadRemotePatientQueues(),
      _loadRemotePatientDocuments(),
    ]);
  }

  Future<void> _loadRemoteFacilities({bool forceRefresh = false}) async {
    if (_databaseFacilitiesLoading) return;
    if (_databaseFacilitiesLoaded && !forceRefresh) return;
    if (!mounted) return;

    setState(() {
      _databaseFacilitiesLoading = true;
    });

    try {
      final records = await _patientPortalService.getFacilities();
      final mapped = records
          .map(FacilityFilterHelper.mapDatabaseFacility)
          .toList(growable: false);
      if (!mounted) return;

      setState(() {
        FacilityFilterHelper.mergeDatabaseFacilities(_facilities, mapped);
        _databaseFacilitiesLoading = false;
        _databaseFacilitiesLoaded = true;
      });
    } catch (_) {
      if (!mounted) return;
      setState(() {
        _databaseFacilitiesLoading = false;
        _databaseFacilitiesLoaded = false;
      });
      _showMessage(
        'Katalog fasilitas belum dapat dimuat. Data lokal tetap ditampilkan.',
      );
    }
  }

  Future<void> _loadRemotePatientReferrals({bool silent = false}) async {
    if (mounted && !silent) {
      setState(() {
        _referralsLoading = true;
        _referralsError = null;
      });
    }

    try {
      final records = await _patientPortalService.getMyReferrals();
      if (!mounted) return;

      setState(() {
        _patientReferrals
          ..clear()
          ..addAll(records);
        _referralsLoading = false;
      });
    } catch (error) {
      if (!mounted || silent) return;
      setState(() {
        _patientReferrals.clear();
        _referralsLoading = false;
        _referralsError = error.toString();
      });
    }
  }

  Future<void> _loadRemotePatientQueues({bool silent = false}) async {
    if (!mounted) return;

    if (!silent) {
      setState(() {
        _queuesLoading = true;
        _queuesError = null;
      });
    }

    try {
      final records = await _patientPortalService.getMyQueues();
      if (!mounted) return;

      setState(() {
        _patientQueues
          ..clear()
          ..addAll(records);
        _queuesLoading = false;
      });
    } catch (error) {
      if (!mounted || silent) return;

      setState(() {
        _patientQueues.clear();
        _queuesLoading = false;
        _queuesError = error.toString();
      });
    }
  }

  Future<void> _loadRemotePatientDocuments({bool silent = false}) async {
    if (mounted && !silent) {
      setState(() {
        _documentsLoading = true;
        _documentsError = null;
      });
    }

    try {
      final records = await _patientPortalService.getMyDocuments();
      if (!mounted) return;

      setState(() {
        _patientDocuments
          ..clear()
          ..addAll(records);
        _documentsLoading = false;
      });
    } catch (error) {
      if (!mounted || silent) return;
      setState(() {
        _patientDocuments.clear();
        _documentsLoading = false;
        _documentsError = error.toString();
      });
    }
  }

  Future<void> _reloadDocumentsAndReferrals() async {
    await _loadRemotePatientReferrals();
    await _loadRemotePatientDocuments();
  }

  Future<void> _loadCurrentProfile() async {
    try {
      final user = await _authService.getCurrentUser();
      final patient = user['patient'] is Map
          ? Map<String, dynamic>.from(user['patient'] as Map)
          : <String, dynamic>{};

      if (!mounted) return;

      setState(() {
        _profileName = user['name']?.toString() ?? 'Pengguna RujukKu';
        _patientId = int.tryParse(patient['id']?.toString() ?? '');
        _profileBirthDate = patient['date_of_birth']?.toString() ?? '';
        _profileGender = patient['gender']?.toString() ?? '';
        _profilePhone = patient['phone']?.toString() ?? '';
        _profileAddress = patient['address']?.toString() ?? '';
      });
    } catch (error) {
      if (!mounted) return;

      setState(() {
        if (_profileName == 'Memuat profil...') {
          _profileName = 'Profil tidak tersedia';
        }
      });

      _showMessage('Gagal memuat profil: $error');
    }
  }

  Future<void> _loadRemoteNotifications({bool silent = false}) async {
    try {
      final records = await _notificationService.getNotifications();
      final notifications = records
          .map(PortalFormatters.mapApiNotification)
          .toList(growable: false);

      int unreadCount;
      try {
        unreadCount = await _notificationService.getUnreadCount();
      } catch (_) {
        unreadCount = notifications
            .where((item) => item['read'] != true)
            .length;
      }

      if (!mounted) return;

      setState(() {
        _notificationItems
          ..clear()
          ..addAll(notifications);
        _serverUnreadCount = unreadCount;
        _notificationsLoaded = true;
      });
    } catch (error) {
      if (!mounted || silent) return;

      setState(() {
        _notificationItems.clear();
        _serverUnreadCount = 0;
        _notificationsLoaded = true;
      });

      _showMessage('Gagal memuat notifikasi: $error');
    }
  }

  Future<void> _ensureOsmFacilitiesLoaded({bool forceRetry = false}) async {
    if (_osmLoading || _osmFacilitiesLoaded) return;
    if (_osmLoadFailed && !forceRetry) return;
    if (!mounted) return;

    setState(() {
      _osmLoading = true;
      _osmLoadFailed = false;
      _osmLoadError = null;
    });

    try {
      final discovered = await _osmFacilityService.fetchSurabayaFacilities(
        forceRefresh: forceRetry,
      );
      if (!mounted) return;

      late final ({int addedCount, int matchedCount}) result;
      setState(() {
        result = FacilityFilterHelper.mergeOsmFacilities(
          _facilities,
          discovered,
        );
        _osmFacilitiesLoaded = true;
        _osmLoading = false;
        _osmLoadFailed = false;
        _osmLoadError = null;
        _visibleFacilityCount = 12;
      });

      _focusSingleMappedFacility(fitAll: true);

      if (discovered.isEmpty && mounted) {
        _showMessage(
          'Belum ada fasilitas bernama yang terpetakan di area OpenStreetMap Surabaya.',
        );
      } else if (mounted) {
        _showMessage(
          '${result.addedCount} fasilitas OSM ditambahkan dan ${result.matchedCount} data katalog dilengkapi koordinat.',
        );
      }
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _osmLoading = false;
        _osmLoadFailed = true;
        _osmLoadError = error is TimeoutException
            ? 'Permintaan lokasi OpenStreetMap melewati batas waktu.'
            : 'Data lokasi OpenStreetMap belum dapat dimuat.';
      });
    }
  }

  // =========================================================
  // FACILITIES, FILTERS & MAP NAVIGATION
  // =========================================================

  List<Map<String, dynamic>> get _filteredFacilities =>
      FacilityFilterHelper.filterFacilities(
        _facilities,
        query: _searchController.text,
        selectedFilter: _selectedFilter,
        selectedAdvancedFilters: _selectedAdvancedFilters,
      );

  void _focusSingleMappedFacility({bool fitAll = false}) {
    if (!_mapReady) return;

    final mappedFacilities = _filteredFacilities.where((facility) {
      return facility['latitude'] is num && facility['longitude'] is num;
    }).toList();

    if (mappedFacilities.isEmpty) return;
    if (mappedFacilities.length > 1 && !fitAll) return;

    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted || !_mapReady) return;

      final points = mappedFacilities.map((facility) {
        return LatLng(
          (facility['latitude'] as num).toDouble(),
          (facility['longitude'] as num).toDouble(),
        );
      }).toList();

      if (points.length == 1) {
        _mapController.move(points.single, 14.5);
      } else {
        final bounds = LatLngBounds.fromPoints(points);
        _mapController.fitCamera(
          CameraFit.bounds(
            bounds: bounds,
            padding: const EdgeInsets.all(34),
            maxZoom: 13.5,
          ),
        );
      }
    });
  }

  void _openFacilityDetails(Map<String, dynamic> facility) {
    setState(() {
      _selectedFacilityDetails = facility;
      _selectedMapFacility = null;
    });
  }

  void _backToFacilityList() {
    setState(() {
      _selectedFacilityDetails = null;
      _selectedMapFacility = null;
    });
  }

  void _openRecommendedFacility() {
    for (final facility in _facilities) {
      final name = facility['name']?.toString().toLowerCase() ?? '';
      if (name.contains('soetomo')) {
        _openFacilityDetails(facility);
        return;
      }
    }
    _showMessage('Informasi fasilitas rekomendasi belum tersedia.');
  }

  void _openAdvancedFilterSheet() {
    showAdvancedFacilityFilterSheet(
      context: context,
      facilities: _facilities,
      selectedFilters: _selectedAdvancedFilters,
      onApply: (selection) {
        setState(() {
          _selectedAdvancedFilters
            ..clear()
            ..addAll(selection);
          _visibleFacilityCount = 12;
          _selectedMapFacility = null;
        });
        _focusSingleMappedFacility(fitAll: true);
      },
    );
  }

  // =========================================================
  // DOCUMENT ACTIONS
  // =========================================================

  List<Map<String, dynamic>> _allPatientDocuments() {
    final result = <Map<String, dynamic>>[];

    for (final document in _patientDocuments) {
      result.add({...document, 'document_source': 'profile'});
    }

    for (final referral in _patientReferrals) {
      final documents = referral['documents'];
      if (documents is! List) continue;

      for (final item in documents.whereType<Map>()) {
        result.add({
          ...Map<String, dynamic>.from(item),
          'document_source': 'referral',
          'referral_code': referral['code']?.toString() ?? '-',
        });
      }
    }

    return result;
  }

  Future<void> _pickAndUploadPatientDocument() async {
    final patientId = _patientId;
    if (patientId == null) {
      _showMessage(
        'Profil pasien belum tersedia. Muat ulang aplikasi lalu coba kembali.',
      );
      return;
    }

    const categories = <Map<String, String>>[
      {'value': 'identity', 'label': 'Identitas pasien'},
      {'value': 'insurance', 'label': 'Kepesertaan BPJS / asuransi'},
      {'value': 'medical_record', 'label': 'Rekam medis'},
      {'value': 'other', 'label': 'Dokumen lainnya'},
    ];

    final category = await showDialog<String>(
      context: context,
      builder: (dialogContext) => SimpleDialog(
        title: Text(
          'Kategori Dokumen',
          style: dashboardTextStyle(
            color: DashboardColors.darkBlue,
            size: 13,
            weight: FontWeight.w800,
          ),
        ),
        children: [
          for (final item in categories)
            SimpleDialogOption(
              onPressed: () => Navigator.pop(dialogContext, item['value']),
              child: Text(
                item['label']!,
                style: dashboardTextStyle(
                  color: DashboardColors.darkBlue,
                  size: 10,
                ),
              ),
            ),
        ],
      ),
    );
    if (category == null || !mounted) return;

    try {
      final file = await FilePicker.pickFile(
        type: FileType.custom,
        allowedExtensions: const ['pdf', 'doc', 'docx'],
      );

      if (file == null || !mounted) return;

      final bytes = await file.readAsBytes();
      if (bytes.isEmpty) {
        throw Exception(
          'Isi file tidak dapat dibaca. Silakan pilih file kembali.',
        );
      }
      if (bytes.length > 10 * 1024 * 1024) {
        throw Exception('Ukuran file maksimal 10 MB.');
      }

      setState(() => _documentUploadInProgress = true);
      await _patientPortalService.uploadPatientDocument(
        patientId: patientId,
        fileName: file.name,
        bytes: bytes,
        category: category,
      );

      if (!mounted) return;
      await _loadRemotePatientDocuments();
      if (!mounted) return;
      _showMessage(
        'Dokumen ${file.name} berhasil diunggah. Status awal: menunggu verifikasi.',
      );
    } catch (error) {
      if (mounted) _showMessage('Gagal mengunggah dokumen: $error');
    } finally {
      if (mounted) setState(() => _documentUploadInProgress = false);
    }
  }

  Future<void> _previewPatientDocument(Map<String, dynamic> document) async {
    final documentId = readDocumentId(document);
    if (documentId == null) {
      _showMessage('ID dokumen tidak valid.');
      return;
    }
    if (!isPdfDocument(document)) {
      _showMessage('Preview tersedia untuk PDF. Dokumen Word dapat diunduh.');
      return;
    }

    try {
      final bytes = await _patientPortalService.getDocumentBytes(
        documentId: documentId,
        source: resolveDocumentSource(document),
        action: 'preview',
      );
      if (!mounted) return;

      final fileName = document['original_name']?.toString() ?? 'Dokumen.pdf';
      await showPatientPdfPreviewDialog(
        context: context,
        documentId: documentId,
        fileName: fileName,
        bytes: bytes,
      );
    } catch (error) {
      if (mounted) _showMessage('Dokumen tidak dapat dibuka: $error');
    }
  }

  Future<void> _downloadPatientDocument(Map<String, dynamic> document) async {
    final documentId = readDocumentId(document);
    if (documentId == null) {
      _showMessage('ID dokumen tidak valid.');
      return;
    }

    final fileName =
        document['original_name']?.toString().trim().isNotEmpty == true
        ? document['original_name'].toString()
        : 'rujukku_document_$documentId';

    try {
      final bytes = await _patientPortalService.getDocumentBytes(
        documentId: documentId,
        source: resolveDocumentSource(document),
        action: 'download',
      );

      final savedLocation = await FilePicker.saveFile(
        dialogTitle: 'Simpan dokumen RujukKu',
        fileName: fileName,
        bytes: bytes,
      );
      if (!mounted) return;
      if (savedLocation == null) {
        _showMessage('Penyimpanan dokumen dibatalkan.');
      } else {
        _showMessage('Dokumen $fileName berhasil disimpan.');
      }
    } catch (error) {
      if (mounted) _showMessage('Gagal mengunduh dokumen: $error');
    }
  }

  Future<void> _confirmDeletePatientDocument(
    Map<String, dynamic> document,
  ) async {
    final documentId = readDocumentId(document);
    final canDelete =
        document['document_source'] == 'profile' &&
        document['can_delete'] == true;

    if (documentId == null) {
      _showMessage('ID dokumen tidak valid.');
      return;
    }
    if (!canDelete) {
      _showMessage(
        'Dokumen ini tidak dapat dihapus. Dokumen rujukan dan dokumen terverifikasi harus dipertahankan.',
      );
      return;
    }

    final fileName = document['original_name']?.toString() ?? 'Dokumen';
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: Text(
          'Hapus dokumen?',
          style: dashboardTextStyle(
            color: DashboardColors.darkBlue,
            size: 13,
            weight: FontWeight.w800,
          ),
        ),
        content: Text(
          'Dokumen "$fileName" akan dihapus dari akun Anda dan tidak dapat dipulihkan. Lanjutkan?',
          style: dashboardTextStyle(
            color: DashboardColors.secondaryText,
            size: 10,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            style: TextButton.styleFrom(foregroundColor: Colors.red.shade700),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );

    if (confirmed != true || !mounted) return;

    setState(() => _deletingDocumentId = documentId);
    try {
      await _patientPortalService.deleteMyDocument(documentId);
      if (!mounted) return;

      await _loadRemotePatientDocuments();
      if (!mounted) return;
      _showMessage('Dokumen "$fileName" berhasil dihapus.');
    } catch (error) {
      if (mounted) {
        _showMessage('Gagal menghapus dokumen: $error');
      }
    } finally {
      if (mounted) setState(() => _deletingDocumentId = null);
    }
  }

  // =========================================================
  // NOTIFICATIONS, PROFILE & NAVIGATION
  // =========================================================

  int get _unreadNotificationCount {
    if (_notificationsLoaded) {
      return _serverUnreadCount;
    }
    return _notificationItems.where((item) => item['read'] != true).length;
  }

  void _openNotifications() {
    setState(() {
      _showNotificationsPage = true;
      _notificationFilter = 'Semua';
    });
  }

  void _closeNotifications() {
    setState(() {
      _showNotificationsPage = false;
    });
  }

  void _goToTab(int index) {
    if (_selectedNavigation == index && !_showNotificationsPage) return;
    setState(() {
      _showNotificationsPage = false;
      _selectedNavigation = index;
    });
    if (index == 1) {
      _loadRemoteFacilities();
      _ensureOsmFacilitiesLoaded();
    }
  }

  Future<void> _tapNotification(Map<String, dynamic> notification) async {
    if (notification['read'] != true) {
      final notificationId = int.tryParse(notification['id'].toString());

      if (notificationId == null) {
        _showMessage('ID notifikasi tidak valid.');
        return;
      }

      try {
        await _notificationService.markAsRead(notificationId);
      } catch (error) {
        if (mounted) {
          _showMessage('Gagal memperbarui notifikasi: $error');
        }
        return;
      }

      if (!mounted) return;

      setState(() {
        notification['read'] = true;
        if (_serverUnreadCount > 0) {
          _serverUnreadCount--;
        }
      });
    }

    final targetTab = notification['tab'] as int? ?? 0;
    _goToTab(targetTab);
  }

  Future<void> _markAllNotificationsRead() async {
    try {
      await _notificationService.markAllAsRead();

      if (!mounted) return;

      setState(() {
        for (final notification in _notificationItems) {
          notification['read'] = true;
        }
        _serverUnreadCount = 0;
      });

      _showMessage('Semua notifikasi berhasil ditandai sudah dibaca.');
    } catch (error) {
      if (mounted) {
        _showMessage('Gagal memperbarui notifikasi: $error');
      }
    }
  }

  Future<void> _editProfile() async {
    await showEditProfileDialog(
      context: context,
      initialName: _profileName,
      initialBirthDate: _profileBirthDate,
      initialGender: _profileGender,
      initialPhone: _profilePhone,
      initialAddress: _profileAddress,
      onSave: ({
        required name,
        required dateOfBirth,
        required gender,
        required phone,
        required address,
      }) async {
        final updatedPatient = await _authService.updatePatientProfile(
          name: name,
          dateOfBirth: dateOfBirth,
          gender: gender,
          phone: phone,
          address: address,
        );

        if (!mounted) return;

        setState(() {
          _profileName = updatedPatient['name']?.toString() ?? name;
          _profileBirthDate = updatedPatient['date_of_birth']?.toString() ?? '';
          _profileGender = updatedPatient['gender']?.toString() ?? '';
          _profilePhone = updatedPatient['phone']?.toString() ?? '';
          _profileAddress = updatedPatient['address']?.toString() ?? '';
        });

        _showMessage('Profil berhasil diperbarui dan disimpan.');
      },
      onError: (message) {
        if (mounted) _showMessage(message);
      },
    );
  }

  Future<void> _confirmLogout() async {
    final shouldLogout = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(20)),
        title: Text(
          'Keluar dari akun?',
          style: GoogleFonts.epilogue(
            color: DashboardColors.darkBlue,
            fontWeight: FontWeight.w800,
          ),
        ),
        content: Text(
          'Kamu akan keluar dari sesi RujukKu pada perangkat ini.',
          style: dashboardTextStyle(
            color: DashboardColors.secondaryText,
            size: 11,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(
              'Batal',
              style: dashboardTextStyle(color: DashboardColors.secondaryText),
            ),
          ),
          TextButton(
            onPressed: () => Navigator.pop(context, true),
            child: Text(
              'Keluar',
              style: dashboardTextStyle(
                color: const Color(0xFFBC5555),
                weight: FontWeight.w800,
              ),
            ),
          ),
        ],
      ),
    );
    if (shouldLogout == true && mounted) {
      try {
        await _authService.logout();
      } catch (_) {
        // AuthService tetap menghapus token lokal pada blok finally.
      }

      if (!mounted) return;

      widget.onLogout();
    }
  }

  void _showEmergencyNotice() {
    _showMessage('Untuk kondisi darurat, hubungi layanan 119.');
  }

  void _showMessage(String message) {
    ScaffoldMessenger.of(context)
      ..hideCurrentSnackBar()
      ..showSnackBar(
        SnackBar(content: Text(message), behavior: SnackBarBehavior.floating),
      );
  }

  // =========================================================
  // BUILD
  // =========================================================

  @override
  Widget build(BuildContext context) {
    final facilities = _filteredFacilities;
    final hasUnreadNotifications = _unreadNotificationCount > 0;

    final pages = <Widget>[
      HomeTab(
        profileName: _profileName,
        profileAddress: _profileAddress,
        unreadNotificationCount: _unreadNotificationCount,
        notificationsLoaded: _notificationsLoaded,
        hasUnreadNotifications: hasUnreadNotifications,
        queuesLoading: _queuesLoading,
        queuesError: _queuesError,
        patientQueues: _patientQueues,
        documentsLoading: _documentsLoading,
        referralsLoading: _referralsLoading,
        documentsError: _documentsError,
        referralsError: _referralsError,
        allPatientDocuments: _allPatientDocuments(),
        onOpenNotifications: _openNotifications,
        onGoToTab: _goToTab,
        onReloadQueues: _loadRemotePatientQueues,
        onReloadDocumentsAndReferrals: _reloadDocumentsAndReferrals,
        onEmergencyTap: _showEmergencyNotice,
      ),
      FaskesTab(
        filteredFacilities: facilities,
        selectedFacilityDetails: _selectedFacilityDetails,
        searchController: _searchController,
        selectedFilter: _selectedFilter,
        selectedAdvancedFilters: _selectedAdvancedFilters,
        visibleFacilityCount: _visibleFacilityCount,
        mapController: _mapController,
        selectedMapFacility: _selectedMapFacility,
        osmLoading: _osmLoading,
        osmLoadFailed: _osmLoadFailed,
        osmLoadError: _osmLoadError,
        hasUnreadNotifications: hasUnreadNotifications,
        onNotificationsTap: _openNotifications,
        onProfileTap: () => _goToTab(4),
        onMessage: _showMessage,
        onSearchChanged: (_) {
          setState(() {
            _visibleFacilityCount = 12;
          });
          _focusSingleMappedFacility();
        },
        onSelectFilter: (filter) {
          setState(() {
            _selectedFilter = filter;
            _visibleFacilityCount = 12;
            _selectedMapFacility = null;
          });
          _focusSingleMappedFacility(fitAll: true);
        },
        onOpenAdvancedFilterSheet: _openAdvancedFilterSheet,
        onRemoveAdvancedFilter: (key) {
          setState(() {
            _selectedAdvancedFilters.remove(key);
            _visibleFacilityCount = 12;
            _selectedMapFacility = null;
          });
          _focusSingleMappedFacility(fitAll: true);
        },
        onMapReady: () {
          _mapReady = true;
          if (_osmFacilitiesLoaded) {
            _focusSingleMappedFacility(fitAll: true);
          }
        },
        onSelectMapFacility: (facility) {
          setState(() => _selectedMapFacility = facility);
        },
        onClearMapSelection: () {
          setState(() => _selectedMapFacility = null);
        },
        onRetryOsm: () => _ensureOsmFacilitiesLoaded(forceRetry: true),
        onOpenFacilityDetails: _openFacilityDetails,
        onBackToFacilityList: _backToFacilityList,
        onOpenRecommendedFacility: _openRecommendedFacility,
        onResetSearch: () {
          setState(() {
            _searchController.clear();
          });
        },
        onShowMoreFacilities: (nextCount) {
          setState(() {
            _visibleFacilityCount = nextCount;
          });
        },
        onBookingReturned: () async {
          if (!mounted) return;
          await _loadRemotePatientQueues();
        },
        onEmergencyTap: _showEmergencyNotice,
      ),
      ReferralsTab(
        referralsLoading: _referralsLoading,
        referralsError: _referralsError,
        patientReferrals: _patientReferrals,
        hasUnreadNotifications: hasUnreadNotifications,
        onNotificationsTap: _openNotifications,
        onProfileTap: () => _goToTab(4),
        onReloadReferrals: _loadRemotePatientReferrals,
        onOpenReferralDetail: (referralId) {
          showPatientReferralDetailDialog(
            context: context,
            detailFuture: _patientPortalService.getMyReferralDetail(referralId),
          );
        },
        onEmergencyTap: _showEmergencyNotice,
      ),
      DocumentsTab(
        allDocuments: _allPatientDocuments(),
        documentsLoading: _documentsLoading,
        referralsLoading: _referralsLoading,
        documentsError: _documentsError,
        referralsError: _referralsError,
        patientId: _patientId,
        documentUploadInProgress: _documentUploadInProgress,
        deletingDocumentId: _deletingDocumentId,
        hasUnreadNotifications: hasUnreadNotifications,
        onNotificationsTap: _openNotifications,
        onProfileTap: () => _goToTab(4),
        onUploadDocument: _pickAndUploadPatientDocument,
        onReloadDocuments: _reloadDocumentsAndReferrals,
        onPreviewDocument: _previewPatientDocument,
        onDownloadDocument: _downloadPatientDocument,
        onDeleteDocument: _confirmDeletePatientDocument,
      ),
      AccountTab(
        profileName: _profileName,
        profileBirthDate: _profileBirthDate,
        profileGender: _profileGender,
        profilePhone: _profilePhone,
        profileAddress: _profileAddress,
        notificationsEnabled: _notificationsEnabled,
        reminderEnabled: _reminderEnabled,
        hasUnreadNotifications: hasUnreadNotifications,
        onNotificationsTap: _openNotifications,
        onProfileTap: () => _goToTab(4),
        onEditProfile: _editProfile,
        onNotificationsEnabledChanged: (value) =>
            setState(() => _notificationsEnabled = value),
        onReminderEnabledChanged: (value) =>
            setState(() => _reminderEnabled = value),
        onMessage: _showMessage,
        onConfirmLogout: _confirmLogout,
      ),
      NotificationsView(
        notifications: _notificationItems,
        unreadNotificationCount: _unreadNotificationCount,
        notificationFilter: _notificationFilter,
        onClose: _closeNotifications,
        onMarkAllRead: _markAllNotificationsRead,
        onSelectFilter: (label) => setState(() => _notificationFilter = label),
        onTapNotification: _tapNotification,
        onOpenSettings: () => _goToTab(4),
      ),
    ];

    return Scaffold(
      backgroundColor: const Color(0xFFF2FAFD),
      // Body tetap memanjang di belakang navigasi agar latar gradient dan
      // efek glass terlihat menyatu, tetapi posisi navigasi dikelola Scaffold.
      extendBody: true,
      body: Stack(
        children: [
          const Positioned.fill(child: AquaBackground()),

          // Satu controller gelembung berada di parent, bukan di setiap tab.
          // Karena itu animasi terus berjalan saat IndexedStack berganti halaman.
          Positioned.fill(
            child: IgnorePointer(
              child: AnimatedBuilder(
                animation: _bubbleController,
                builder: (context, child) =>
                    CustomPaint(painter: BubblePainter(_bubbleController)),
              ),
            ),
          ),

          Positioned.fill(
            child: IndexedStack(
              index: _showNotificationsPage ? 5 : _selectedNavigation,
              children: pages,
            ),
          ),
        ],
      ),
      // Jangan posisikan navigasi dengan Positioned di dalam body Stack.
      // bottomNavigationBar menghormati batas bawah Scaffold dan safe area.
      bottomNavigationBar: DashboardBottomNav(
        selectedIndex: _selectedNavigation,
        onSelectTab: _goToTab,
      ),
    );
  }
}
