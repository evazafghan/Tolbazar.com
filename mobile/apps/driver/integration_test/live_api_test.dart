// Integration test: the real Driver app against a live API (Phase 14). mobile/integration_test.sh starts a
// throwaway API with the MobileE2ESeeder TEST DATA, keeps its outbox and dispatcher running, and passes the
// tokens as --dart-define values. The customer's order and the store's steps go through the same API; only
// the device position is fixed (at the store).
import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:integration_test/integration_test.dart';
import 'package:tolbazar_driver/api/api_client.dart';
import 'package:tolbazar_driver/api/models.dart';
import 'package:tolbazar_driver/app.dart';
import 'package:tolbazar_driver/screens/home_screen.dart';
import 'package:tolbazar_driver/screens/job_screen.dart';
import 'package:tolbazar_driver/state/device_location.dart';
import 'package:tolbazar_driver/state/driver_session.dart';
import 'package:tolbazar_driver/state/session_storage.dart';
import 'package:tolbazar_driver/widgets/job_map.dart';

const apiUrl = String.fromEnvironment('API_URL');
const driverToken = String.fromEnvironment('E2E_DRIVER_TOKEN');
const driverPhone = String.fromEnvironment('E2E_DRIVER_PHONE');
const customerToken = String.fromEnvironment('E2E_CUSTOMER_TOKEN');
const address = String.fromEnvironment('E2E_ADDRESS');
const vendorToken = String.fromEnvironment('E2E_VENDOR_TOKEN');
const business = String.fromEnvironment('E2E_BUSINESS');
const store = String.fromEnvironment('E2E_STORE');
const offer = String.fromEnvironment('E2E_OFFER');

/// TEST ONLY: keeps the session in memory instead of the device keychain.
class MemoryStorage implements SessionStorage {
  MemoryStorage(this.values);
  final Map<String, String> values;

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async =>
      value == null ? values.remove(key) : values[key] = value;
}

/// TEST ONLY: a phone standing at the store (Kabul Electronics, Shahr-e Naw), without the location plugin.
class AtTheStore implements DeviceLocation {
  const AtTheStore();

  @override
  Future<({LatLng at, int? accuracy})?> current() async => (at: const LatLng(34.533, 69.165), accuracy: 8);
}

Future<dynamic> api(String method, String path, String token, {Object? body, bool idempotent = false}) async {
  final req = http.Request(method, Uri.parse('$apiUrl$path'))
    ..headers.addAll({
      'Accept': 'application/json',
      'Authorization': 'Bearer $token',
      if (body != null) 'Content-Type': 'application/json',
      if (idempotent) 'Idempotency-Key': 'it-${Random().nextInt(1 << 32)}-${DateTime.now().microsecondsSinceEpoch}',
    });
  if (body != null) req.body = jsonEncode(body);
  final res = await http.Response.fromStream(await req.send());
  if (res.statusCode >= 300) throw StateError('$method $path → ${res.statusCode} ${res.body}');
  return res.body.isEmpty ? null : jsonDecode(res.body);
}

/// The texts on screen, for timeout messages.
String screenText() => find
    .byType(Text)
    .evaluate()
    .map((e) => (e.widget as Text).data ?? (e.widget as Text).textSpan?.toPlainText() ?? '')
    .where((t) => t.trim().isNotEmpty)
    .join(' | ');

/// Pumps frames while real network calls and the app's own polling run, until [f] is on screen.
Future<void> waitFor(WidgetTester tester, Finder f, {int seconds = 30, bool gone = false}) async {
  final end = DateTime.now().add(Duration(seconds: seconds));
  while (gone ? f.evaluate().isNotEmpty : f.evaluate().isEmpty) {
    if (DateTime.now().isAfter(end)) fail('Timed out waiting for $f${gone ? ' to go' : ''}\nOn screen: ${screenText()}');
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 250)));
    await tester.pump();
  }
}

/// Waits for [f] while network calls finish, scrolling the front-most list every second in case
/// [f] sits below the fold of a lazily built list.
Future<void> waitForScrolling(WidgetTester tester, Finder f, {int seconds = 30}) async {
  final end = DateTime.now().add(Duration(seconds: seconds));
  for (var tick = 1; f.evaluate().isEmpty; tick++) {
    if (DateTime.now().isAfter(end)) fail('Timed out waiting for $f\nOn screen: ${screenText()}');
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 250)));
    await tester.pump();
    final lists = find.byType(Scrollable);
    if (tick % 4 == 0 && f.evaluate().isEmpty && lists.evaluate().isNotEmpty) {
      await tester.drag(lists.last, const Offset(0, -300), warnIfMissed: false);
      await tester.pump();
    }
  }
}

/// Waits (scrolling if needed) until [f] is built and, for a button, enabled (it is disabled while
/// the previous request runs), then taps it and lets the network answer.
Future<void> tapWhenShown(WidgetTester tester, Finder f, {int seconds = 30}) async {
  await waitForScrolling(tester, f, seconds: seconds);
  final end = DateTime.now().add(Duration(seconds: seconds));
  bool enabled() => switch (tester.widget(f.first)) { ButtonStyleButton b => b.enabled, _ => true };
  while (!enabled()) {
    if (DateTime.now().isAfter(end)) fail('Timed out waiting for $f to be enabled\nOn screen: ${screenText()}');
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 250)));
    await tester.pump();
  }
  // Centred, not at the top edge where a pinned app bar would take the tap.
  await Scrollable.ensureVisible(tester.element(f.first), alignment: 0.5);
  await tester.pump();
  await tester.tap(f.first);
  await tester.pump();
}

void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();
  WidgetController.hitTestWarningShouldBeFatal = true; // a tap that misses fails here, not later
  HttpOverrides.global = null; // under `flutter test` on the host, HTTP is stubbed out otherwise

  testWidgets('a TolBazar driver goes online, gets a real order, picks it up and delivers it with the code', (tester) async {
    if ([apiUrl, driverToken, customerToken, vendorToken, business, store, offer, address].any((v) => v.isEmpty)) {
      fail('Run with mobile/integration_test.sh (it passes the API address and tokens).');
    }
    // A customer orders with TolBazar delivery; the store accepts, prepares and marks it ready.
    final placed = await tester.runAsync(() async {
      await api('DELETE', '/cart/items', customerToken);
      await api('PUT', '/cart/items/$offer', customerToken, body: {'qty': 1});
      final quote = (await api('POST', '/checkout/quote', customerToken, body: {
        'address_id': address,
        'fulfillment': [{'store': store, 'method': 'platform_delivery'}],
      }))['data'] as Map;
      expect(quote['placeable'], isTrue, reason: '${quote['issues']}');
      final order = (await api('POST', '/orders', customerToken,
          body: {'quote_id': quote['quote_id'], 'payment_method': 'cod'}, idempotent: true))['data'] as Map;
      final vo = ((order['vendor_orders'] as List).first as Map)['uuid'] as String;
      for (final step in ['accept', 'preparing', 'ready']) {
        await api('POST', '/vendor/businesses/$business/orders/$vo/$step', vendorToken);
      }
      return (order: order['uuid'] as String, vendorOrder: vo);
    });

    JobMap.tilesEnabled = false; // map tiles come from a third party; not part of this test
    OfferCard.ticking = false;
    final session = DriverSession(
      api: ApiClient(baseUrl: apiUrl, locale: 'en'),
      storage: MemoryStorage({'locale': 'en', 'token': driverToken, 'phone': driverPhone}),
      platform: Platform.isIOS ? 'ios' : 'android',
      location: const AtTheStore(),
    );
    await tester.pumpWidget(DriverApp(session: session));
    await tester.runAsync(() => session.load(null));
    await waitFor(tester, find.byKey(const Key('online')));
    await tapWhenShown(tester, find.byKey(const Key('online')));

    // The outbox creates the job and the dispatcher offers it to drivers near the store; the app polls.
    final accept = find.byWidgetPredicate((w) => w.key is ValueKey<String> && (w.key! as ValueKey<String>).value.startsWith('accept-'));
    await tapWhenShown(tester, accept, seconds: 120);
    await waitFor(tester, find.byType(JobScreen));
    await tapWhenShown(tester, find.byKey(const Key('arrived-pickup')));
    await tapWhenShown(tester, find.byKey(const Key('picked-up')));
    await waitFor(tester, find.byKey(const Key('delivery-code')));

    // The customer reads the delivery code in their app and tells the driver.
    final code = await tester.runAsync(() async =>
        ((await api('GET', '/orders/${placed!.order}/vendor-orders/${placed.vendorOrder}/delivery', customerToken))['data'] as Map)['delivery_code'] as String);
    await tester.enterText(find.byKey(const Key('delivery-code')), code!);
    await tapWhenShown(tester, find.byKey(const Key('deliver')));
    await waitFor(tester, find.byType(JobScreen), gone: true);

    final order = await tester.runAsync(() async => (await api('GET', '/orders/${placed!.order}', customerToken))['data'] as Map);
    expect(((order!['vendor_orders'] as List).first as Map)['status'], 'delivered');
    await tester.runAsync(() => session.setOnline(false));
    expect(tester.takeException(), isNull);
  });
}
