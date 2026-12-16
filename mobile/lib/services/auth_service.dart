import 'dart:async';
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../config/api_config.dart';
import 'token_storage/token_storage.dart';

class AuthApiException implements Exception {
  final String message;

  const AuthApiException(this.message);

  @override
  String toString() => message;
}

class AuthService {
  AuthService({http.Client? client, TokenStorage? storage})
    : _client = client ?? http.Client(),
      _storage = storage ?? TokenStorage();

  final http.Client _client;
  final TokenStorage _storage;

  static const String _tokenKey = 'rujukku_access_token';

  Future<String?> readToken() {
    return _storage.read(_tokenKey);
  }

  Future<void> clearSession() {
    return _storage.delete(_tokenKey);
  }

  Map<String, dynamic> _decodeResponse(http.Response response) {
    try {
      final decoded = jsonDecode(response.body);

      if (decoded is Map<String, dynamic>) {
        return decoded;
      }
    } catch (_) {
      // Respons bukan JSON.
    }

    return <String, dynamic>{};
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) {
      return value;
    }

    return <String, dynamic>{};
  }

  String _errorMessage(
    Map<String, dynamic> body, {
    String fallback = 'Permintaan tidak dapat diproses.',
  }) {
    final errors = body['errors'];

    if (errors is Map) {
      for (final value in errors.values) {
        if (value is List && value.isNotEmpty) {
          return value.first.toString();
        }
      }
    }

    final message = body['message'];

    if (message is String && message.isNotEmpty) {
      return message;
    }

    return fallback;
  }

  Future<http.Response> _post(
    String endpoint, {
    Map<String, dynamic>? body,
    String? token,
  }) async {
    try {
      return await _client
          .post(
            Uri.parse('${ApiConfig.baseUrl}$endpoint'),
            headers: {
              'Accept': 'application/json',
              if (body != null) 'Content-Type': 'application/json',
              if (token != null) 'Authorization': 'Bearer $token',
            },
            body: body == null ? null : jsonEncode(body),
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const AuthApiException('Koneksi ke server melewati batas waktu.');
    } on http.ClientException {
      throw const AuthApiException(
        'Tidak dapat terhubung ke server RujukKu. '
        'Periksa koneksi dan alamat API.',
      );
    }
  }

  Future<http.Response> _get(String endpoint, {String? token}) async {
    try {
      return await _client
          .get(
            Uri.parse('${ApiConfig.baseUrl}$endpoint'),
            headers: {
              'Accept': 'application/json',
              if (token != null) 'Authorization': 'Bearer $token',
            },
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const AuthApiException('Koneksi ke server melewati batas waktu.');
    } on http.ClientException {
      throw const AuthApiException(
        'Tidak dapat terhubung ke server RujukKu. '
        'Periksa koneksi dan alamat API.',
      );
    }
  }

  Future<http.Response> _patch(
    String endpoint, {
    required Map<String, dynamic> body,
    required String token,
  }) async {
    try {
      return await _client
          .patch(
            Uri.parse('${ApiConfig.baseUrl}$endpoint'),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
              'Authorization': 'Bearer $token',
            },
            body: jsonEncode(body),
          )
          .timeout(ApiConfig.timeout);
    } on TimeoutException {
      throw const AuthApiException('Koneksi ke server melewati batas waktu.');
    } on http.ClientException {
      throw const AuthApiException(
        'Tidak dapat terhubung ke server RujukKu. '
        'Periksa koneksi dan alamat API.',
      );
    }
  }

  String? _normalizeDate(String value) {
    final raw = value.trim();
    if (raw.isEmpty) return null;

    final isoMatch = RegExp(r'^(\d{4})-(\d{1,2})-(\d{1,2})$').firstMatch(raw);
    if (isoMatch != null) {
      final year = int.parse(isoMatch.group(1)!);
      final month = int.parse(isoMatch.group(2)!);
      final day = int.parse(isoMatch.group(3)!);
      final date = DateTime(year, month, day);

      if (date.year != year || date.month != month || date.day != day) {
        throw const AuthApiException('Tanggal lahir tidak valid.');
      }

      return '${year.toString().padLeft(4, '0')}-'
          '${month.toString().padLeft(2, '0')}-'
          '${day.toString().padLeft(2, '0')}';
    }

    final localMatch = RegExp(r'^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$')
        .firstMatch(raw);
    if (localMatch != null) {
      final day = int.parse(localMatch.group(1)!);
      final month = int.parse(localMatch.group(2)!);
      final year = int.parse(localMatch.group(3)!);
      final date = DateTime(year, month, day);

      if (date.year != year || date.month != month || date.day != day) {
        throw const AuthApiException('Tanggal lahir tidak valid.');
      }

      return '${year.toString().padLeft(4, '0')}-'
          '${month.toString().padLeft(2, '0')}-'
          '${day.toString().padLeft(2, '0')}';
    }

    throw const AuthApiException(
      'Format tanggal lahir gunakan DD-MM-YYYY atau YYYY-MM-DD.',
    );
  }

  // AKTIVASI AKUN PASIEN
  // Pasien menerima kode aktivasi dari fasilitas kesehatan (dashboard
  // RujukKu), lalu membuat email & password untuk aplikasi.
  Future<Map<String, dynamic>> activatePatient({
    required String activationCode,
    required String email,
    required String password,
    required String passwordConfirmation,
  }) async {
    final response = await _post(
      '/patient/activate',
      body: {
        'activation_code': activationCode.trim().toUpperCase(),
        'email': email.trim(),
        'password': password,
        'password_confirmation': passwordConfirmation,
      },
    );

    final body = _decodeResponse(response);

    if (response.statusCode != 200 && response.statusCode != 201) {
      throw AuthApiException(
        _errorMessage(
          body,
          fallback: 'Aktivasi gagal. Periksa kembali kode aktivasi Anda.',
        ),
      );
    }

    final data = _asMap(body['data']);
    final token = data['token'];

    if (token is! String || token.isEmpty) {
      throw const AuthApiException(
        'Token aktivasi tidak ditemukan pada respons server.',
      );
    }

    await _storage.write(_tokenKey, token);

    try {
      return await getCurrentUser();
    } catch (_) {
      await clearSession();
      rethrow;
    }
  }

  // LOGIN
  Future<Map<String, dynamic>> login({
    required String email,
    required String password,
  }) async {
    final response = await _post(
      '/login',
      body: {'email': email.trim(), 'password': password},
    );

    final body = _decodeResponse(response);

    if (response.statusCode != 200) {
      throw AuthApiException(
        _errorMessage(
          body,
          fallback: 'Login gagal. Periksa email dan password.',
        ),
      );
    }

    final data = _asMap(body['data']);
    final token = data['token'];

    if (token is! String || token.isEmpty) {
      throw const AuthApiException(
        'Token login tidak ditemukan pada respons server.',
      );
    }

    // Simpan token secara terenkripsi.
    await _storage.write(_tokenKey, token);

    // Verifikasi token menggunakan endpoint /me.
    try {
      return await getCurrentUser();
    } catch (_) {
      await clearSession();
      rethrow;
    }
  }

  // AMBIL PROFIL PENGGUNA
  Future<Map<String, dynamic>> getCurrentUser() async {
    final token = await readToken();

    if (token == null || token.isEmpty) {
      throw const AuthApiException(
        'Sesi login tidak ditemukan. Silakan login kembali.',
      );
    }

    final response = await _get('/me', token: token);

    final body = _decodeResponse(response);

    if (response.statusCode == 401) {
      await clearSession();
      throw const AuthApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    if (response.statusCode != 200) {
      throw AuthApiException(
        _errorMessage(body, fallback: 'Gagal mengambil profil pengguna.'),
      );
    }

    final data = _asMap(body['data']);
    final user = _asMap(data['user']);

    if (user.isEmpty) {
      throw const AuthApiException('Data profil pengguna tidak ditemukan.');
    }

    return user;
  }

  // UPDATE PROFIL PASIEN
  Future<Map<String, dynamic>> updatePatientProfile({
    required String name,
    required String dateOfBirth,
    required String gender,
    required String phone,
    required String address,
  }) async {
    final token = await readToken();

    if (token == null || token.isEmpty) {
      throw const AuthApiException(
        'Sesi login tidak ditemukan. Silakan login kembali.',
      );
    }

    final response = await _patch(
      '/patient/profile',
      token: token,
      body: {
        'name': name.trim(),
        'date_of_birth': _normalizeDate(dateOfBirth),
        'gender': gender.trim().isEmpty ? null : gender.trim(),
        'phone': phone.trim().isEmpty ? null : phone.trim(),
        'address': address.trim().isEmpty ? null : address.trim(),
      },
    );

    final body = _decodeResponse(response);

    if (response.statusCode == 401) {
      await clearSession();
      throw const AuthApiException(
        'Sesi telah berakhir. Silakan login kembali.',
      );
    }

    if (response.statusCode != 200) {
      throw AuthApiException(
        _errorMessage(body, fallback: 'Gagal menyimpan perubahan profil.'),
      );
    }

    final patient = _asMap(body['data']);
    if (patient.isEmpty) {
      throw const AuthApiException(
        'Server tidak mengembalikan data profil yang diperbarui.',
      );
    }

    return patient;
  }

  // LOGOUT
  Future<void> logout() async {
    final token = await readToken();

    if (token == null) {
      return;
    }

    try {
      final response = await _post('/logout', token: token);

      if (response.statusCode != 200) {
        final body = _decodeResponse(response);
        throw AuthApiException(
          _errorMessage(body, fallback: 'Logout dari server gagal.'),
        );
      }
    } finally {
      // Token lokal tetap dihapus meskipun server tidak terjangkau.
      await clearSession();
    }
  }
}
