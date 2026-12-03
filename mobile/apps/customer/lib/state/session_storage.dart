import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Where the session survives app restarts. The API token and guest cart token are
/// credentials, so production uses the platform keystore (Keychain / Android Keystore).
abstract interface class SessionStorage {
  Future<String?> read(String key);
  Future<void> write(String key, String? value);
}

class SecureSessionStorage implements SessionStorage {
  const SecureSessionStorage([this._storage = const FlutterSecureStorage()]);
  final FlutterSecureStorage _storage;

  @override
  Future<String?> read(String key) => _storage.read(key: key);

  @override
  Future<void> write(String key, String? value) => value == null
      ? _storage.delete(key: key)
      : _storage.write(key: key, value: value);
}
