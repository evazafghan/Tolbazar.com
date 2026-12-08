// TEST ONLY: starts the real app against the fake backend.
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_customer/api/api_client.dart';
import 'package:tolbazar_customer/api/models.dart';
import 'package:tolbazar_customer/app.dart';
import 'package:tolbazar_customer/screens/auction_screen.dart';
import 'package:tolbazar_customer/state/app_session.dart';
import 'package:tolbazar_customer/state/device_location.dart';
import 'package:tolbazar_customer/widgets/auction_widgets.dart';
import 'package:tolbazar_customer/widgets/delivery_tracking.dart';

import 'fake_backend.dart';

/// TEST ONLY: a device position without the platform plugin (null = permission refused).
class FakeLocation implements DeviceLocation {
  FakeLocation([this.position = const LatLng(34.52, 69.15)]);
  LatLng? position;

  @override
  Future<LatLng?> current() async => position;
}

class Harness {
  Harness(this.backend, this.storage, this.session);
  final FakeBackend backend;
  final MemorySessionStorage storage;
  final AppSession session;
}

/// Starts the real app against the fake backend on a phone-sized screen.
Future<Harness> pumpApp(
  WidgetTester tester, {
  String locale = 'ps',
  Size size = const Size(412, 915),
  Map<String, String>? saved,
  void Function(FakeBackend backend)? configure,
  FakeLocation? location,
}) async {
  DeliveryTrackingCard.polling = false; // a 15 s timer never lets frames settle
  AuctionScreen.polling = false;
  Ticker.ticking = false;
  // The recorded auctions were live at this time (they end 2026-12-09T04:33:41Z).
  Ticker.clock = () => DateTime.utc(2026, 12, 8, 5);
  tester.view.devicePixelRatio = 2.625;
  tester.view.physicalSize = size * 2.625;
  addTearDown(tester.view.reset);
  final backend = FakeBackend();
  configure?.call(backend);
  final storage = MemorySessionStorage()
    ..values.addAll({'locale': locale, ...?saved});
  final session = AppSession(
    api: ApiClient(
      baseUrl: 'https://api.test/api/v1',
      locale: 'ps',
      client: backend.client,
    ),
    storage: storage,
    platform: 'android',
    location: location ?? FakeLocation(),
  );
  await tester.pumpWidget(TolbazarApp(session: session));
  await tester.runAsync(() => session.load(null));
  await tester.pumpAndSettle();
  return Harness(backend, storage, session);
}

/// Scrolls the visible page until [f] is built, then brings its first match into view.
Future<void> scrollTo(WidgetTester tester, Finder f) async {
  for (var i = 0; i < 30 && f.evaluate().isEmpty; i++) {
    await tester.drag(find.byType(Scrollable).first, const Offset(0, -300));
    await tester.pumpAndSettle();
  }
  await tester.ensureVisible(f.first);
  await tester.pumpAndSettle();
}

Future<void> tapTab(WidgetTester tester, IconData icon) async {
  await tester.tap(
    find.descendant(
      of: find.byType(NavigationBar),
      matching: find.byIcon(icon),
    ),
  );
  await tester.pumpAndSettle();
}
