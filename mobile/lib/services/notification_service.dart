
import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'auth_service.dart';

class NotificationService {
  NotificationService({
    AuthService? authService,
  }) : _authService = authService ?? AuthService();

  final AuthService _authService;

  Future<Map<String, dynamic>> _request(
    String method,
    String path,
  ) async {
    final token = await _authService.readToken();

    if (token == null || token.isEmpty) {
      throw Exception('Sesi login tidak ditemukan. Silakan login kembali.');
    }

    final uri = Uri.parse('${ApiConfig.baseUrl}$path');

    final headers = {
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
    };

    late http.Response response;

    try {
      if (method == 'GET') {
        response = await http
            .get(uri, headers: headers)
            .timeout(ApiConfig.timeout);
      } else if (method == 'PATCH') {
        response = await http
            .patch(uri, headers: headers)
            .timeout(ApiConfig.timeout);
      } else {
        throw Exception('Metode API tidak didukung.');
      }
    } on TimeoutException {
      throw Exception('Koneksi server melewati batas waktu.');
    } on http.ClientException {
      throw Exception('Tidak dapat terhubung ke server RujukKu.');
    }

    Map<String, dynamic> body;

    try {
      final decoded = jsonDecode(response.body);

      if (decoded is! Map) {
        throw const FormatException();
      }

      body = Map<String, dynamic>.from(decoded);
    } catch (_) {
      throw Exception('Respons server tidak dapat dibaca.');
    }

    if (response.statusCode < 200 || response.statusCode >= 300) {
      throw Exception(
        body['message']?.toString() ??
            'Permintaan notifikasi gagal (${response.statusCode}).',
      );
    }

    return body;
  }

  // Mengambil daftar notifikasi pengguna.
  Future<List<Map<String, dynamic>>> getNotifications({
    int perPage = 100,
  }) async {
    final response = await _request(
      'GET',
      '/notifications?per_page=$perPage',
    );

    final pagination = response['data'];

    if (pagination is! Map) {
      return [];
    }

    final records = pagination['data'];

    if (records is! List) {
      return [];
    }

    return records
        .whereType<Map>()
        .map(
          (item) => Map<String, dynamic>.from(item),
        )
        .toList();
  }

  // Mengambil jumlah notifikasi yang belum dibaca.
  Future<int> getUnreadCount() async {
    final response = await _request(
      'GET',
      '/notifications/unread-count',
    );

    final data = response['data'];

    if (data is! Map) {
      return 0;
    }

    final count = data['unread_count'];

    if (count is int) return count;

    return int.tryParse(count?.toString() ?? '') ?? 0;
  }

  // Menandai satu notifikasi telah dibaca.
  Future<void> markAsRead(int notificationId) async {
    await _request(
      'PATCH',
      '/notifications/$notificationId/read',
    );
  }

  // Menandai semua notifikasi telah dibaca.
  Future<void> markAllAsRead() async {
    await _request(
      'PATCH',
      '/notifications/read-all',
    );
  }
}
