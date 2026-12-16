import 'dart:async';
import 'dart:convert';
import 'dart:typed_data';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'auth_service.dart';

class PatientPortalApiException implements Exception {
  const PatientPortalApiException(this.message);

  final String message;

  @override
  String toString() => message;
}

/// API khusus area pasien: rujukan pribadi dan dokumen pribadi.
/// Semua request dokumen memakai Bearer token; file tidak dibuka secara publik.
class PatientPortalService {
  PatientPortalService({AuthService? authService, http.Client? client})
    : _authService = authService ?? AuthService(),
      _client = client ?? http.Client();

  final AuthService _authService;
  final http.Client _client;

  Future<String> _readAccessToken() async {
    final token = await _authService.readToken();
    if (token == null || token.isEmpty) {
      throw const PatientPortalApiException(
        'Sesi login tidak ditemukan. Silakan login kembali.',
      );
    }
    return token;
  }

  Map<String, dynamic> _decodeJson(String responseBody) {
    try {
      final decoded = jsonDecode(responseBody);
      if (decoded is Map) return Map<String, dynamic>.from(decoded);
    } catch (_) {
      // Body respons bisa berupa file atau teks server, bukan JSON.
    }
    return <String, dynamic>{};
  }

  String _responseError(http.Response response, {String? fallback}) {
    final body = _decodeJson(response.body);
    final errors = body['errors'];
    if (errors is Map) {
      for (final value in errors.values) {
        if (value is List && value.isNotEmpty) {
          return value.first.toString();
        }
      }
    }
    final message = body['message']?.toString();
    if (message != null && message.trim().isNotEmpty) return message;
    return fallback ?? 'Permintaan ke server gagal (${response.statusCode}).';
  }

  Future<Map<String, dynamic>> _getJson(String path) async {
    final token = await _readAccessToken();

    late http.Response response;
    try {
      response = await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}$path'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const PatientPortalApiException(
        'Koneksi ke server melewati batas waktu.',
      );
    } on http.ClientException {
      throw const PatientPortalApiException(
        'Tidak dapat terhubung ke server RujukKu. Periksa koneksi dan alamat API.',
      );
    }

    if (response.statusCode == 401) {
      await _authService.clearSession();
      throw const PatientPortalApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    final body = _decodeJson(response.body);
    if (body.isEmpty) {
      throw PatientPortalApiException(
        'Respons server tidak dapat dibaca (${response.statusCode}).',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw PatientPortalApiException(_responseError(response));
    }

    return body;
  }

  List<Map<String, dynamic>> _readPaginatedRecords(
    Map<String, dynamic> response,
  ) {
    final payload = response['data'];
    final records = payload is Map ? payload['data'] : payload;

    if (records is! List) return <Map<String, dynamic>>[];

    return records
        .whereType<Map>()
        .map((item) => Map<String, dynamic>.from(item))
        .toList(growable: false);
  }

  Map<String, dynamic> _readSingleRecord(Map<String, dynamic> response) {
    final value = response['data'];
    if (value is Map) return Map<String, dynamic>.from(value);
    throw const PatientPortalApiException('Data dari server tidak ditemukan.');
  }

  /// Mengambil katalog fasilitas aktif dari Laravel.
  /// Data yang tidak tersedia pada tabel fasilitas tidak dibuat-buat di Flutter.
  Future<List<Map<String, dynamic>>> getFacilities({
    String? search,
    String? type,
    int perPage = 100,
  }) async {
    final queryParameters = <String, String>{'per_page': '$perPage'};
    final normalizedSearch = search?.trim() ?? '';
    final normalizedType = type?.trim() ?? '';

    if (normalizedSearch.isNotEmpty) {
      queryParameters['search'] = normalizedSearch;
    }
    if (normalizedType.isNotEmpty) {
      queryParameters['type'] = normalizedType;
    }

    final query = Uri(queryParameters: queryParameters).query;
    final response = await _getJson('/facilities?$query');
    return _readPaginatedRecords(response);
  }

  Future<List<Map<String, dynamic>>> getMyReferrals({int perPage = 100}) async {
    final response = await _getJson('/patient/referrals?per_page=$perPage');
    return _readPaginatedRecords(response);
  }

  Future<Map<String, dynamic>> getMyReferralDetail(int referralId) async {
    final response = await _getJson('/patient/referrals/$referralId');
    return _readSingleRecord(response);
  }

  Future<List<Map<String, dynamic>>> getMyDocuments({int perPage = 100}) async {
    final response = await _getJson('/patient/documents?per_page=$perPage');
    return _readPaginatedRecords(response);
  }

  /// Upload ke endpoint Laravel yang sudah ada. Patient ID berasal dari /api/me;
  /// DocumentService tetap memverifikasi bahwa pasien adalah pemilik akun.
  Future<Map<String, dynamic>> uploadPatientDocument({
    required int patientId,
    required String fileName,
    required Uint8List bytes,
    required String category,
  }) async {
    final token = await _readAccessToken();
    final request = http.MultipartRequest(
      'POST',
      Uri.parse('${ApiConfig.baseUrl}/patients/$patientId/documents'),
    );

    request.headers.addAll({
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    });
    request.fields['category'] = category;
    request.files.add(
      http.MultipartFile.fromBytes('file', bytes, filename: fileName),
    );

    late http.Response response;
    try {
      final streamed = await _client.send(request).timeout(ApiConfig.timeout);
      response = await http.Response.fromStream(streamed)
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const PatientPortalApiException(
        'Upload melewati batas waktu. Periksa koneksi lalu coba lagi.',
      );
    } on http.ClientException {
      throw const PatientPortalApiException(
        'Tidak dapat mengirim dokumen ke server. Periksa koneksi dan alamat API.',
      );
    }

    if (response.statusCode == 401) {
      await _authService.clearSession();
      throw const PatientPortalApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    final body = _decodeJson(response.body);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw PatientPortalApiException(
        _responseError(
          response,
          fallback: 'Upload dokumen gagal (${response.statusCode}).',
        ),
      );
    }

    if (body.isEmpty) {
      throw const PatientPortalApiException(
        'Server tidak mengembalikan konfirmasi upload.',
      );
    }
    return _readSingleRecord(body);
  }

  /// Menghapus dokumen profil milik pasien yang sedang login.
  /// Laravel akan menolak dokumen yang bukan milik pengunggah atau sudah verified.
  Future<void> deleteMyDocument(int documentId) async {
    if (documentId <= 0) {
      throw const PatientPortalApiException('ID dokumen tidak valid.');
    }

    final token = await _readAccessToken();
    late http.Response response;

    try {
      response = await _client
          .delete(
            Uri.parse('${ApiConfig.baseUrl}/patient/documents/$documentId'),
            headers: {
              'Accept': 'application/json',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const PatientPortalApiException(
        'Penghapusan dokumen melewati batas waktu. Silakan coba kembali.',
      );
    } on http.ClientException {
      throw const PatientPortalApiException(
        'Tidak dapat menghubungi server untuk menghapus dokumen.',
      );
    }

    if (response.statusCode == 401) {
      await _authService.clearSession();
      throw const PatientPortalApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw PatientPortalApiException(
        _responseError(
          response,
          fallback: 'Penghapusan dokumen gagal (${response.statusCode}).',
        ),
      );
    }
  }

  /// Mengambil byte file privat melalui endpoint preview/download Laravel.
  /// `source` bernilai patient atau referral, `action` preview atau download.
  Future<Uint8List> getDocumentBytes({
    required int documentId,
    required String source,
    required String action,
  }) async {
    if (documentId <= 0) {
      throw const PatientPortalApiException('ID dokumen tidak valid.');
    }
    if (!const {'patient', 'referral'}.contains(source)) {
      throw const PatientPortalApiException('Jenis dokumen tidak dikenali.');
    }
    if (!const {'preview', 'download'}.contains(action)) {
      throw const PatientPortalApiException('Aksi dokumen tidak dikenali.');
    }

    final token = await _readAccessToken();
    final uri = Uri.parse(
      '${ApiConfig.baseUrl}/documents/$source/$documentId/$action',
    );

    late http.Response response;
    try {
      response = await _client
          .get(
            uri,
            headers: {
              'Accept': action == 'preview' ? 'application/pdf' : '*/*',
              'Authorization': 'Bearer $token',
            },
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const PatientPortalApiException(
        'Pengambilan file melewati batas waktu.',
      );
    } on http.ClientException {
      throw const PatientPortalApiException(
        'Tidak dapat mengambil file dari server. Periksa koneksi dan alamat API.',
      );
    }

    if (response.statusCode == 401) {
      await _authService.clearSession();
      throw const PatientPortalApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      final bodyText = utf8.decode(response.bodyBytes, allowMalformed: true);
      final errorResponse = http.Response(
        bodyText,
        response.statusCode,
        headers: response.headers,
        request: response.request,
      );
      throw PatientPortalApiException(
        _responseError(
          errorResponse,
          fallback: 'File gagal diambil (${response.statusCode}).',
        ),
      );
    }

    if (response.bodyBytes.isEmpty) {
      throw const PatientPortalApiException('File dokumen kosong.');
    }
    return response.bodyBytes;
  }

  /// Daftar layanan aktif; Flutter menyaring berdasarkan facility_id dari respons.
  Future<List<Map<String, dynamic>>> getServices({int perPage = 100}) async {
    final response = await _getJson(
      '/services?status=active&per_page=$perPage',
    );
    return _readPaginatedRecords(response);
  }

  /// Daftar dokter yang benar-benar terhubung ke fasilitas di tabel users.
  Future<List<Map<String, dynamic>>> getDoctors({
    required int facilityId,
    int perPage = 50,
  }) async {
    final response = await _getJson(
      '/doctors?facility_id=$facilityId&per_page=$perPage',
    );
    return _readPaginatedRecords(response);
  }

  Future<List<Map<String, dynamic>>> getServiceSchedules({
    required int serviceId,
    String? dateFrom,
    int perPage = 100,
  }) async {
    final parameters = <String, String>{
      'service_id': '$serviceId',
      'status': 'open',
      'per_page': '$perPage',
    };
    if (dateFrom != null && dateFrom.trim().isNotEmpty) {
      parameters['date_from'] = dateFrom;
    }
    final query = Uri(queryParameters: parameters).query;
    final response = await _getJson('/service-schedules?$query');
    return _readPaginatedRecords(response);
  }

  Future<Map<String, dynamic>> createQueueBooking({
    required int serviceScheduleId,
    int? referralId,
    String? notes,
  }) async {
    final response = await _postJson('/queues', {
      'service_schedule_id': serviceScheduleId,
      'referral_id': ?referralId,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
    });
    return _readSingleRecord(response);
  }

  Future<List<Map<String, dynamic>>> getMyQueues({int perPage = 100}) async {
    final response = await _getJson('/patient/queues?per_page=$perPage');
    return _readPaginatedRecords(response);
  }

  Future<void> cancelMyQueue(int queueId) async {
    if (queueId <= 0) {
      throw const PatientPortalApiException('ID antrean tidak valid.');
    }
    await _patchJson('/patient/queues/$queueId/cancel', const {});
  }

  Future<Map<String, dynamic>> _postJson(
    String path,
    Map<String, dynamic> payload,
  ) async {
    return _sendJson('POST', path, payload);
  }

  Future<Map<String, dynamic>> _patchJson(
    String path,
    Map<String, dynamic> payload,
  ) async {
    return _sendJson('PATCH', path, payload);
  }

  Future<Map<String, dynamic>> _sendJson(
    String method,
    String path,
    Map<String, dynamic> payload,
  ) async {
    final token = await _readAccessToken();
    final uri = Uri.parse('${ApiConfig.baseUrl}$path');
    final headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      'Authorization': 'Bearer $token',
    };

    late http.Response response;
    try {
      final request = http.Request(method, uri)
        ..headers.addAll(headers)
        ..body = jsonEncode(payload);
      final streamed = await _client.send(request).timeout(ApiConfig.timeout);
      response = await http.Response.fromStream(streamed)
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const PatientPortalApiException(
        'Permintaan ke server melewati batas waktu.',
      );
    } on http.ClientException {
      throw const PatientPortalApiException(
        'Tidak dapat terhubung ke server RujukKu.',
      );
    }

    if (response.statusCode == 401) {
      await _authService.clearSession();
      throw const PatientPortalApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    final body = _decodeJson(response.body);
    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw PatientPortalApiException(_responseError(response));
    }
    if (body.isEmpty) {
      throw const PatientPortalApiException(
        'Respons server tidak dapat dibaca.',
      );
    }
    return body;
  }
}
