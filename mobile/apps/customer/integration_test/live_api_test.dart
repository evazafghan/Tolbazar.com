// Integration tests: the real app against a live API (Phase 14). mobile/integration_test.sh starts a
// throwaway API with the MobileE2ESeeder TEST DATA and passes its address and the customer's token as
// --dart-define values. Nothing here is faked except the device position.
import 'dart:convert';
import 'dart:io';
import 'dart:math';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:integration_test/integration_test.dart';
import 'package:tolbazar_customer/api/api_client.dart';
import 'package:tolbazar_customer/api/models.dart';
import 'package:tolbazar_customer/app.dart';
import 'package:tolbazar_customer/screens/auction_screen.dart';
import 'package:tolbazar_customer/state/app_session.dart';
import 'package:tolbazar_customer/state/device_location.dart';
import 'package:tolbazar_customer/state/session_storage.dart';
import 'package:tolbazar_customer/widgets/auction_widgets.dart';
import 'package:tolbazar_customer/widgets/delivery_tracking.dart';

const apiUrl = String.fromEnvironment('API_URL');
const customerToken = String.fromEnvironment('E2E_CUSTOMER_TOKEN');
const customerPhone = String.fromEnvironment('E2E_CUSTOMER_PHONE');
const offer = String.fromEnvironment('E2E_OFFER');

/// TEST ONLY: keeps the session in memory instead of the platform keystore.
class MemoryStorage implements SessionStorage {
  MemoryStorage(this.values);
  final Map<String, String> values;

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async =>
      value == null ? values.remove(key) : values[key] = value;
}

/// TEST ONLY: a device in central Kabul without the location plugin.
class KabulLocation implements DeviceLocation {
  const KabulLocation();

  @override
  Future<LatLng?> current() async => const LatLng(34.54, 69.18);
}

/// Calls the live API directly, for test setup and for checking what the app did.
Future<dynamic> api(
  String method,
  String path, {
  Object? body,
  Map<String, String> headers = const {},
}) async {
  final req = http.Request(method, Uri.parse('$apiUrl$path'))
    ..headers.addAll({
      'Accept': 'application/json',
      'Authorization': 'Bearer $customerToken',
      if (body != null) 'Content-Type': 'application/json',
      ...headers,
    });
  if (body != null) req.body = jsonEncode(body);
  final res = await http.Response.fromStream(await req.send());
  if (res.statusCode >= 300) {
    throw StateError('$method $path → ${res.statusCode} ${res.body}');
  }
  return res.body.isEmpty ? null : jsonDecode(res.body);
}

Future<AppSession> start(WidgetTester tester, {String locale = 'en', bool signedIn = true}) async {
  DeliveryTrackingCard.polling = false;
  AuctionScreen.polling = false;
  Ticker.ticking = false; // a one-second countdown never lets frames settle
  final session = AppSession(
    api: ApiClient(baseUrl: apiUrl, locale: locale),
    storage: MemoryStorage({
      'locale': locale,
      if (signedIn) 'token': customerToken,
      if (signedIn) 'phone': customerPhone,
    }),
    platform: Platform.isIOS ? 'ios' : 'android',
    location: const KabulLocation(),
  );
  await tester.pumpWidget(TolbazarApp(session: session));
  await tester.runAsync(() => session.load(null));
  await tester.pump();
  return session;
}

/// The texts on screen, for timeout messages.
String screenText() => find
    .byType(Text)
    .evaluate()
    .map((e) => (e.widget as Text).data ?? (e.widget as Text).textSpan?.toPlainText() ?? '')
    .where((t) => t.trim().isNotEmpty)
    .join(' | ');

/// Pumps frames while real network calls finish, until [f] is on screen.
Future<void> waitFor(WidgetTester tester, Finder f, {int seconds = 30}) async {
  final end = DateTime.now().add(Duration(seconds: seconds));
  while (f.evaluate().isEmpty) {
    if (DateTime.now().isAfter(end)) fail('Timed out waiting for $f\nOn screen: ${screenText()}');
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
  // Under `flutter test` on the host, HTTP is stubbed out unless the override is removed.
  HttpOverrides.global = null;

  setUpAll(() {
    if (apiUrl.isEmpty || customerToken.isEmpty || offer.isEmpty) {
      fail('Run with mobile/integration_test.sh (needs API_URL, E2E_CUSTOMER_TOKEN, E2E_OFFER).');
    }
  });

  testWidgets('a guest searches in Pashto and finds a product from the live catalogue', (tester) async {
    await start(tester, locale: 'ps', signedIn: false);
    await tapWhenShown(
      tester,
      find.descendant(of: find.byType(NavigationBar), matching: find.byIcon(Icons.search)),
    );
    await waitFor(tester, find.byType(TextField));
    await tester.enterText(find.byType(TextField), 'A15');
    await tester.testTextInput.receiveAction(TextInputAction.search);
    await waitFor(tester, find.textContaining('A15'));
    expect(tester.takeException(), isNull);
  });

  testWidgets('a signed-in customer checks out with pickup and gets a pickup code', (tester) async {
    await tester.runAsync(() async {
      await api('DELETE', '/cart/items');
      await api('PUT', '/cart/items/$offer', body: {'qty': 1});
    });
    final before = await tester.runAsync(() async => ((await api('GET', '/orders'))['data'] as List).length);

    await start(tester);
    await tapWhenShown(tester, find.byType(NavigationDestination).at(2)); // cart
    await tapWhenShown(tester, find.byKey(const Key('checkout')));
    await tapWhenShown(tester, find.byKey(const Key('method-kabul-electronics-pickup')));
    await tapWhenShown(tester, find.byKey(const Key('place-order')));
    await waitFor(tester, find.byKey(const Key('placed-banner')));
    expect(find.textContaining(RegExp(r'^\d{6}$')), findsWidgets); // the pickup code

    final orders = (await tester.runAsync(() async => (await api('GET', '/orders'))['data'] as List))!;
    expect(orders.length, before! + 1);
    expect((orders.first as Map)['status'], 'in_progress');
    expect(tester.takeException(), isNull);
  });

  testWidgets('a signed-in customer bids the minimum on a live auction and leads', (tester) async {
    final live = await tester.runAsync(() async {
      final list = (await api('GET', '/auctions'))['data'] as List;
      return list.cast<Map<String, dynamic>>().firstWhere((a) => a['status'] == 'live');
    });
    final uuid = live!['uuid'] as String;

    await start(tester);
    await tapWhenShown(tester, find.byKey(const Key('open-auctions')));
    await tapWhenShown(tester, find.byKey(Key('auction-$uuid')));
    await waitForScrolling(tester, find.byKey(const Key('bid-amount')));

    final detail = await tester.runAsync(() async => (await api('GET', '/auctions/$uuid'))['data'] as Map);
    final minimum = Money.fromJson((detail!['minimum_bid'] as Map).cast<String, dynamic>());
    // A step or two above the minimum, so a rerun on the same database still bids enough.
    final amount = minimum.amount + Random().nextInt(3) * ((detail['min_increment'] as Map)['amount'] as int);
    await Scrollable.ensureVisible(tester.element(find.byKey(const Key('bid-amount'))), alignment: 0.5);
    await tester.pump();
    await tester.enterText(find.byKey(const Key('bid-amount')), '${amount ~/ 100}');
    await tapWhenShown(tester, find.byKey(const Key('place-bid')));
    await waitFor(tester, find.text('Your bid is in. You are the highest bidder.'));

    final bids = await tester.runAsync(() async => (await api('GET', '/auctions/$uuid/bids'))['data'] as List);
    final top = bids!.first as Map;
    expect(top['is_you'], isTrue);
    expect((top['amount'] as Map)['amount'], amount);
    expect(tester.takeException(), isNull);
  });
}
