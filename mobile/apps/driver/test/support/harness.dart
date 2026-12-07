// TEST ONLY: starts the real Driver app against the fake backend.
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_driver/api/api_client.dart';
import 'package:tolbazar_driver/api/models.dart';
import 'package:tolbazar_driver/app.dart';
import 'package:tolbazar_driver/screens/home_screen.dart';
import 'package:tolbazar_driver/state/device_location.dart';
import 'package:tolbazar_driver/state/driver_session.dart';
import 'package:tolbazar_driver/state/session_storage.dart';
import 'package:tolbazar_driver/widgets/job_map.dart';

import 'fake_backend.dart';

/// TEST ONLY: keeps values in memory instead of the device keychain.
class MemorySessionStorage implements SessionStorage {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async => value == null ? values.remove(key) : values[key] = value;
}

/// TEST ONLY: a device position without the platform plugin (null = permission refused).
class FakeLocation implements DeviceLocation {
  FakeLocation([this.position = const LatLng(34.52, 69.15)]);
  LatLng? position;

  @override
  Future<({LatLng at, int? accuracy})?> current() async => position == null ? null : (at: position!, accuracy: 8);
}

class Harness {
  Harness(this.backend, this.storage, this.session);
  final FakeBackend backend;
  final MemorySessionStorage storage;
  final DriverSession session;
}

/// Starts the app on a phone-sized screen; [signedIn] restores a saved driver token.
Future<Harness> pumpApp(
  WidgetTester tester, {
  String locale = 'en',
  Size size = const Size(412, 915),
  bool signedIn = true,
  FakeBackend? backend,
  FakeLocation? location,
}) async {
  tester.view.devicePixelRatio = 2.625;
  tester.view.physicalSize = size * 2.625;
  addTearDown(tester.view.reset);
  JobMap.tilesEnabled = false; // no network in tests
  OfferCard.ticking = false; // the one-second countdown never lets frames settle
  final b = backend ?? FakeBackend();
  final storage = MemorySessionStorage()
    ..values.addAll({'locale': locale, if (signedIn) 'token': 'driver-token', if (signedIn) 'phone': '+93700000009'});
  final session = DriverSession(
    api: ApiClient(baseUrl: 'https://api.test/api/v1', locale: locale, client: b.client),
    storage: storage,
    platform: 'android',
    location: location ?? FakeLocation(),
    timers: false,
  );
  await tester.pumpWidget(DriverApp(session: session));
  await tester.runAsync(() => session.load(null));
  await tester.pumpAndSettle();
  return Harness(b, storage, session);
}

/// Scrolls the top-most list until the widget with [key] is built and visible, then taps it.
Future<void> tapKey(WidgetTester tester, String key) async {
  final f = find.byKey(Key(key));
  if (f.evaluate().isEmpty) {
    await tester.scrollUntilVisible(
      f,
      200,
      scrollable: find.descendant(of: find.byType(ListView).last, matching: find.byType(Scrollable)).first,
    );
  }
  await tester.ensureVisible(f);
  await tester.pumpAndSettle();
  await tester.tap(f);
  await tester.pumpAndSettle();
}

/// Lets a snack bar time out so it does not cover buttons at the bottom.
Future<void> dismissToasts(WidgetTester tester) async {
  await tester.pump(const Duration(seconds: 5));
  await tester.pumpAndSettle();
}
