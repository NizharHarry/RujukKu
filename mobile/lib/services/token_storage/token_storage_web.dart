import 'package:web/web.dart' as web;

import 'token_storage.dart';

class PlatformTokenStorage implements TokenStorage {
  @override
  Future<String?> read(String key) async =>
      web.window.localStorage.getItem(key);

  @override
  Future<void> write(String key, String value) async =>
      web.window.localStorage.setItem(key, value);

  @override
  Future<void> delete(String key) async =>
      web.window.localStorage.removeItem(key);
}
