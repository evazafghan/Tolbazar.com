import 'dart:io' show Platform;
import 'dart:ui' show PlatformDispatcher;

import 'package:flutter/material.dart';

import 'api/api_client.dart';
import 'app.dart';
import 'state/app_session.dart';
import 'state/session_storage.dart';

/// API base URL, set at build time:
///   flutter run --dart-define=API_URL=https://api.tolbazar.com/api/v1
/// Android emulator default reaches a dev API on the host machine.
const apiUrl = String.fromEnvironment(
  'API_URL',
  defaultValue: 'http://10.0.2.2:8000/api/v1',
);

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  final session = AppSession(
    api: ApiClient(baseUrl: apiUrl, locale: 'ps'),
    storage: const SecureSessionStorage(),
    platform: Platform.isIOS ? 'ios' : 'android',
  );
  runApp(TolbazarApp(session: session));
  try {
    await session.load(PlatformDispatcher.instance.locale);
  } on ApiException {
    // Offline at start: browsing screens show their own retry.
  }
}
