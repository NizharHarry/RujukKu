import 'package:flutter/foundation.dart' show kIsWeb;


class ApiConfig {
  static const String _configuredBaseUrl = String.fromEnvironment(
    'RUJUKKU_API_BASE_URL',
  );

  /// Alamat API RujukKu.
  /// - `--dart-define=RUJUKKU_API_BASE_URL=...` selalu diutamakan.
  /// - Versi web (Safari/Chrome) disajikan oleh server RujukKu sendiri di
  ///   `/app`, jadi API diambil dari alamat halaman yang sama
  ///   (mis. http://192.168.1.5:8000/api) — tidak perlu build ulang saat IP
  ///   laptop berubah.
  /// - Android Emulator: 10.0.2.2 mengarah ke localhost komputer host.
  static String get baseUrl {
    if (_configuredBaseUrl.isNotEmpty) return _configuredBaseUrl;
    if (kIsWeb) return '${Uri.base.origin}/api';
    return 'http://10.0.2.2:8000/api';
  }

  static const Duration timeout = Duration(seconds: 20);
}
