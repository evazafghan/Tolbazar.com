import 'dart:io' show SocketException;

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/testing.dart';
import 'package:tolbazar_customer/api/api_client.dart';
import 'package:tolbazar_customer/app.dart';
import 'package:tolbazar_customer/state/app_session.dart';

import 'support/fake_backend.dart';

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
}) async {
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

void main() {
  for (final (code, dir) in [
    ('ps', TextDirection.rtl),
    ('fa', TextDirection.rtl),
    ('en', TextDirection.ltr),
  ]) {
    for (final width in [412.0, 320.0]) {
      testWidgets(
        '$code at ${width.toInt()} px: ${dir.name} layout, every tab renders without overflow',
        (tester) async {
          await pumpApp(tester, locale: code, size: Size(width, 780));
          expect(
            Directionality.of(tester.element(find.byType(NavigationBar))),
            dir,
          );
          for (final icon in [
            Icons.search,
            Icons.shopping_cart_outlined,
            Icons.favorite_border,
            Icons.person_outline,
            Icons.home_outlined,
          ]) {
            await tapTab(tester, icon);
            expect(tester.takeException(), isNull, reason: 'tab $icon');
          }
        },
      );
    }
  }

  testWidgets(
    'Pashto home: localized text, prices with ؋ and Pashto digits, line-height 1.7',
    (tester) async {
      await pumpApp(tester);
      expect(find.text('ټول بازار'), findsOneWidget);
      expect(
        find.text('سوپرمارکيټ او خوراکي توکي'),
        findsOneWidget,
      ); // category from the API, in Pashto
      await scrollTo(tester, find.text('وچې مېوې'));
      expect(find.text('وچې مېوې'), findsWidgets); // product name
      expect(find.text('؋ ۶۶۵'), findsWidgets);
      final style = DefaultTextStyle.of(
        tester.element(find.text('وچې مېوې').first),
      ).style.merge(tester.widget<Text>(find.text('وچې مېوې').first).style);
      expect(style.height, 1.7);
      expect(style.fontFamily, 'packages/tolbazar_ui/Vazirmatn');
    },
  );

  testWidgets(
    'search sends the query and filters, and shows the count in Pashto digits',
    (tester) async {
      final h = await pumpApp(tester);
      await tapTab(tester, Icons.search);
      await tester.enterText(find.byType(TextField), 'چای');
      await tester.testTextInput.receiveAction(TextInputAction.search);
      await tester.pumpAndSettle();
      final last = h.backend.requests.lastWhere(
        (r) => r.url.path.endsWith('/products'),
      );
      expect(last.url.queryParameters['q'], 'چای');
      expect(find.text('۲۴ توکي'), findsOneWidget);

      await tester.ensureVisible(find.byType(FilterChip));
      await tester.pumpAndSettle();
      await tester.tap(find.byType(FilterChip));
      await tester.pumpAndSettle();
      expect(h.backend.requests.last.url.queryParameters['in_stock'], '1');
    },
  );

  testWidgets('category chip on home opens search filtered by that category', (
    tester,
  ) async {
    final h = await pumpApp(tester, locale: 'en');
    await tester.tap(find.text('Supermarkets & Grocery'));
    await tester.pumpAndSettle();
    expect(h.backend.requests.last.url.queryParameters['category'], isNotEmpty);
    expect(
      find.widgetWithText(InputChip, 'Supermarkets & Grocery'),
      findsOneWidget,
    );
  });

  testWidgets(
    'product page: sale end in Solar Hijri, add to cart creates a guest cart, badge updates',
    (tester) async {
      final h = await pumpApp(tester);
      await scrollTo(tester, find.text('وچې مېوې'));
      await tester.tap(find.text('وچې مېوې').first);
      await tester.pumpAndSettle();
      // 2027-01-03 12:05 UTC is 13 Jadi (مرغومی) 1405 in Kabul.
      expect(find.textContaining('۱۴۰۵ مرغومی ۱۳'), findsOneWidget);
      await scrollTo(tester, find.byIcon(Icons.add_shopping_cart));
      await tester.tap(find.byIcon(Icons.add_shopping_cart));
      await tester.pumpAndSettle();
      expect(
        h.backend.calls,
        containsAllInOrder([
          'POST /cart',
          'GET /cart',
          'PUT /cart/items/01a23bcb-f182-7522-9106-3424f5d365e6',
        ]),
      );
      expect(
        h.backend.requests.last.headers['X-Cart-Token'],
        'guest-cart-token',
      );
      expect(h.storage.values['cart_token'], 'guest-cart-token');
      expect(find.text('کراچۍ ته ورګډ شو'), findsOneWidget); // Added to cart
      tester.state<NavigatorState>(find.byType(Navigator)).pop();
      await tester.pumpAndSettle();
      expect(
        find.descendant(of: find.byType(Badge), matching: find.text('۲')),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'cart: groups by store, shows the minimum-order shortfall, checkout stays disabled',
    (tester) async {
      await pumpApp(
        tester,
        locale: 'en',
        saved: {'cart_token': 'guest-cart-token'},
        configure: (b) => b
          ..cartHasItems = true
          ..editCart = (cart) {
            final g =
                (cart['groups'] as List)[1]
                    as Map<String, dynamic>; // Kabul Electronics, min AFN 1,000
            g['subtotal'] = {
              'amount': 60000,
              'currency': 'AFN',
              'formatted': 'AFN 600',
            };
            g['meets_min_order'] = false;
            return cart;
          },
      );
      await tapTab(tester, Icons.shopping_cart_outlined);
      expect(find.text('E2E Store'), findsOneWidget);
      expect(find.text('Kabul Electronics – Shahr-e Naw'), findsOneWidget);
      await tester.scrollUntilVisible(
        find.textContaining('minimum order'),
        200,
      );
      expect(
        find.text("Add AFN 400 more to reach this store's minimum order."),
        findsOneWidget,
      );
      await tester.scrollUntilVisible(find.text('Checkout'), 200);
      expect(
        tester
            .widget<FilledButton>(find.widgetWithText(FilledButton, 'Checkout'))
            .onPressed,
        isNull,
      );
      expect(
        find.text('Checkout opens soon. Your cart is saved.'),
        findsOneWidget,
      );
    },
  );

  testWidgets(
    'sign in: wrong code shows a Pashto error, right code merges the guest cart and opens the wishlist',
    (tester) async {
      final h = await pumpApp(
        tester,
        saved: {'cart_token': 'guest-cart-token'},
      );
      await tapTab(tester, Icons.favorite_border);
      await tester.tap(find.widgetWithText(FilledButton, 'ننوتل'));
      await tester.pumpAndSettle();

      await tester.enterText(
        find.byKey(const Key('phone')),
        '۰۷۹۰ ۱۲۳ ۴۵۶',
      ); // typed with Pashto digits
      await tester.tap(find.widgetWithText(FilledButton, 'کوډ ولېږئ'));
      await tester.pumpAndSettle();
      final otp = h.backend.requests.lastWhere(
        (r) => r.url.path.endsWith('/otp/request'),
      );
      expect(otp.body, contains('"phone":"0790123456"'));

      await tester.enterText(find.byKey(const Key('code')), '000000');
      await tester.tap(find.widgetWithText(FilledButton, 'تایید او ننوتل'));
      await tester.pumpAndSettle();
      expect(find.text('دا کوډ سم نه دی.'), findsOneWidget);
      expect(h.session.signedIn, isFalse);

      await tester.enterText(find.byKey(const Key('code')), correctCode);
      await tester.tap(find.widgetWithText(FilledButton, 'تایید او ننوتل'));
      await tester.pumpAndSettle();
      expect(h.session.signedIn, isTrue);
      expect(h.storage.values['token'], 'test-token');
      expect(
        h.storage.values.containsKey('cart_token'),
        isFalse,
        reason: 'guest cart was merged and forgotten',
      );
      expect(h.backend.calls, contains('POST /cart/merge'));
      final verify = h.backend.requests.lastWhere(
        (r) => r.url.path.endsWith('/otp/verify'),
      );
      expect(verify.body, contains('"app":"customer"'));
      expect(find.byType(ListTile), findsWidgets); // wishlist items
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets(
    'signing out forgets the token even when the server is unreachable',
    (tester) async {
      final h = await pumpApp(
        tester,
        locale: 'en',
        saved: {'token': 'test-token', 'phone': '+93790123456'},
      );
      await tapTab(tester, Icons.person_outline);
      expect(find.textContaining('+93790123456'), findsOneWidget);
      await tester.tap(find.text('Sign out'));
      await tester.pumpAndSettle();
      expect(h.session.signedIn, isFalse);
      expect(h.storage.values.containsKey('token'), isFalse);
    },
  );

  testWidgets(
    'language switch: Pashto → English flips to LTR, refetches and is remembered',
    (tester) async {
      final h = await pumpApp(tester);
      await tapTab(tester, Icons.person_outline);
      await tester.tap(find.text('English'));
      await tester.pumpAndSettle();
      expect(
        Directionality.of(tester.element(find.byType(NavigationBar))),
        TextDirection.ltr,
      );
      expect(h.storage.values['locale'], 'en');
      await tapTab(tester, Icons.home_outlined);
      await scrollTo(tester, find.text('Mixed dried fruit 1kg'));
      expect(find.text('Mixed dried fruit 1kg'), findsWidgets);
      expect(h.backend.requests.last.headers['Accept-Language'], 'en');
    },
  );

  testWidgets('offline: a friendly error with retry, never a raw message', (
    tester,
  ) async {
    final session = AppSession(
      api: ApiClient(
        baseUrl: 'https://api.test/api/v1',
        locale: 'en',
        client: MockClient((_) => throw const SocketException('unreachable')),
      ),
      storage: MemorySessionStorage()..values['locale'] = 'en',
      platform: 'android',
    );
    await tester.pumpWidget(TolbazarApp(session: session));
    await tester.runAsync(() => session.load(null));
    await tester.pumpAndSettle();
    expect(find.text("You're offline. Showing what we have."), findsOneWidget);
    expect(find.text('Try again'), findsOneWidget);
  });
}
