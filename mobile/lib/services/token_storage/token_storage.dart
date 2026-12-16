import 'token_storage_io.dart'
    if (dart.library.js_interop) 'token_storage_web.dart' as platform;

/// Penyimpanan token login.
///
/// - Android/iOS : flutter_secure_storage (Keystore/Keychain).
/// - Web (Safari/Chrome): localStorage browser. flutter_secure_storage versi web
///   butuh WebCrypto yang hanya tersedia di HTTPS, sedangkan RujukKu di jaringan
///   lokal diakses lewat `http://<IP-laptop>:8000/app`.
abstract class TokenStorage {
  factory TokenStorage() = platform.PlatformTokenStorage;

  Future<String?> read(String key);

  Future<void> write(String key, String value);

  Future<void> delete(String key);
}
