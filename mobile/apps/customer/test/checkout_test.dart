import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'support/fake_backend.dart';
import 'support/harness.dart';

// Ids in the recorded fixtures (web/packages/api-client/fixtures/en/{quote,order}.json).
const quoteId = '01a24657-4d32-7191-b1b0-4f4c72c10a6d';
const pickupPart =
    '01a24657-4d8b-7b02-baca-02b2d308d54a'; // Kabul Electronics, pickup
const deliveryPart =
    '01a24657-4d96-754b-a344-1292162f3d09'; // Pamir Grocery, delivery

const signedIn = {'token': 'test-token', 'phone': '+93790000001'};

Future<Harness> pumpSignedIn(
  WidgetTester tester, {
  String locale = 'en',
  Size size = const Size(412, 915),
  void Function(FakeBackend b)? configure,
  FakeLocation? location,
}) => pumpApp(
  tester,
  locale: locale,
  size: size,
  saved: signedIn,
  location: location,
  configure: (b) {
    b.cartHasItems = true;
    configure?.call(b);
  },
);

Future<void> openCheckout(WidgetTester tester) async {
  // The whole destination: on narrow screens the count badge covers the icon's centre.
  await tester.tap(find.byType(NavigationDestination).at(2));
  await tester.pumpAndSettle();
  await reveal(tester, find.byKey(const Key('checkout')));
  await tester.tap(find.byKey(const Key('checkout')));
  await tester.pumpAndSettle();
}

/// Scrolls the top screen's list (not a route underneath) until [f] is built and visible.
Future<void> reveal(WidgetTester tester, Finder f, {bool up = false}) async {
  for (var i = 0; i < 30 && f.evaluate().isEmpty; i++) {
    await tester.drag(find.byType(ListView).last, Offset(0, up ? 300 : -300));
    await tester.pumpAndSettle();
  }
  await tester.ensureVisible(f.first);
  await tester.pumpAndSettle();
}

Future<void> tapKey(WidgetTester tester, String key) async {
  await reveal(tester, find.byKey(Key(key)));
  await tester.tap(find.byKey(Key(key)));
  await tester.pumpAndSettle();
}

Map<String, dynamic> lastBody(FakeBackend b, String method, String path) =>
    jsonDecode(
      b.requests
          .lastWhere((r) => r.method == method && r.url.path.endsWith(path))
          .body,
    ) as Map<String, dynamic>;

void main() {
  testWidgets(
    'checkout: two stores, choose how to receive, place a cash order with an idempotency key',
    (tester) async {
      final h = await pumpSignedIn(tester);
      await openCheckout(tester);

      // Priced by the API for the default saved address.
      expect(
        lastBody(h.backend, 'POST', '/checkout/quote')['address_id'],
        '01a24657-4aac-7439-8e21-e9fcd329beb7',
      );
      expect(find.byKey(const Key('group-pamir-grocery')), findsOneWidget);
      expect(
        find.byKey(const Key('group-kabul-electronics-karte-se')),
        findsOneWidget,
      );
      expect(find.text('Not offered by this store'), findsWidgets);
      await reveal(tester, find.text('You save AFN 145.50'));
      // Order total from the quote.
      expect(find.text('AFN 1,959.50'), findsWidgets);

      // Switching Pamir Grocery to pickup asks the API for a new price.
      await tapKey(tester, 'method-pamir-grocery-pickup');
      final fulfillment =
          lastBody(h.backend, 'POST', '/checkout/quote')['fulfillment'] as List;
      final pamir = ((fixture('en', 'quote')['data'] as Map)['groups'] as List)
          .cast<Map<String, dynamic>>()
          .firstWhere(
            (g) => g['store']['slug'] == 'pamir-grocery',
          )['store']['uuid'];
      expect(fulfillment, [
        {'store': pamir, 'method': 'pickup'},
      ]);

      await tester.enterText(
        find.byKey(const Key('checkout-note')),
        'Ring twice',
      );
      await tapKey(tester, 'place-order');

      final place = h.backend.requests.lastWhere(
        (r) => r.method == 'POST' && r.url.path.endsWith('/orders'),
      );
      expect(place.headers['Idempotency-Key'], 'checkout-$quoteId');
      expect(jsonDecode(place.body), {
        'quote_id': quoteId,
        'payment_method': 'cod',
        'note': 'Ring twice',
      });

      // Order screen: thank-you banner, one section per store, pickup code.
      expect(find.byKey(const Key('placed-banner')), findsOneWidget);
      expect(find.byKey(const Key('vendor-order-$pickupPart')), findsOneWidget);
      expect(
        find.byKey(const Key('vendor-order-$deliveryPart')),
        findsOneWidget,
      );
      expect(find.text('421628'), findsOneWidget);
      expect(h.session.cartCount, 0);
    },
  );

  testWidgets(
    'a changed price is shown, re-quoted, and the order can then be placed',
    (tester) async {
      final h = await pumpSignedIn(
        tester,
        configure: (b) => b.placeError = 'PRICE_CHANGED',
      );
      await openCheckout(tester);
      final quotes = h.backend.calls
          .where((c) => c == 'POST /checkout/quote')
          .length;

      await tapKey(tester, 'place-order');
      await reveal(
        tester,
        find.text('Prices or stock changed. Please check your order again.'),
        up: true,
      );
      expect(
        h.backend.calls.where((c) => c == 'POST /checkout/quote').length,
        quotes + 1,
      );
      expect(find.byKey(const Key('placed-banner')), findsNothing);

      await tapKey(tester, 'place-order');
      expect(find.byKey(const Key('placed-banner')), findsOneWidget);
    },
  );

  testWidgets('guests are asked to sign in before checkout', (tester) async {
    final h = await pumpApp(
      tester,
      locale: 'en',
      saved: {'cart_token': 'guest-cart-token'},
      configure: (b) => b.cartHasItems = true,
    );
    await openCheckout(tester);
    expect(find.byKey(const Key('phone')), findsOneWidget);
    expect(h.backend.calls, isNot(contains('POST /checkout/quote')));
  });

  testWidgets(
    'new address uses the device location and is used for the quote',
    (tester) async {
      final h = await pumpSignedIn(tester);
      await openCheckout(tester);
      await tapKey(tester, 'add-address');

      await tester.enterText(
        find.byKey(const Key('address-name')),
        'Gul Ahmad',
      );
      await tester.enterText(
        find.byKey(const Key('address-phone')),
        '0790000123',
      );
      await tester.enterText(
        find.byKey(const Key('address-landmark')),
        'Behind the blue mosque',
      );
      await tester.tap(find.byKey(const Key('address-province')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Kabul').last);
      await tester.pumpAndSettle();

      // Without a location the address can't be saved.
      await tapKey(tester, 'address-save');
      expect(h.backend.calls, isNot(contains('POST /me/addresses')));
      expect(
        find.text("Your location is needed so stores can deliver to you."),
        findsWidgets,
      );

      await tapKey(tester, 'address-locate');
      expect(find.text('Location set'), findsOneWidget);
      await tapKey(tester, 'address-save');

      final body = lastBody(h.backend, 'POST', '/me/addresses');
      expect(body['location'], {'lat': 34.52, 'lng': 69.15});
      expect(body['province_code'], 'AF-KAB');
      expect(body['recipient_phone'], '0790000123');
      final saved = h.backend.addresses.last['uuid'];
      expect(
        lastBody(h.backend, 'POST', '/checkout/quote')['address_id'],
        saved,
      );
      expect(find.text('Gul Ahmad'), findsOneWidget); // listed and selected
    },
  );

  testWidgets('refused location permission is explained', (tester) async {
    await pumpSignedIn(tester, location: FakeLocation(null));
    await openCheckout(tester);
    await tapKey(tester, 'add-address');
    await tapKey(tester, 'address-locate');
    expect(
      find.text(
        "We couldn't get your location. Allow location access and try again.",
      ),
      findsOneWidget,
    );
  });

  testWidgets('orders list → order → cancel one store with a reason', (
    tester,
  ) async {
    final h = await pumpSignedIn(tester);
    await tapTab(tester, Icons.person_outline);
    await tester.tap(find.byKey(const Key('my-orders')));
    await tester.pumpAndSettle();
    expect(find.text('Order TB-261205-RXSPG3'), findsOneWidget);

    await tester.tap(find.text('Order TB-261205-RXSPG3'));
    await tester.pumpAndSettle();
    expect(find.byKey(const Key('placed-banner')), findsNothing);

    await tapKey(tester, 'cancel-$pickupPart');
    await tester.tap(find.byKey(const Key('reason-found_cheaper')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('confirm-cancel')));
    await tester.pumpAndSettle();

    expect(lastBody(h.backend, 'POST', '/cancel'), {
      'reason_code': 'found_cheaper',
    });
    expect(
      h.backend.calls,
      contains(
        'POST /orders/01a24657-4d7c-744d-837b-6e119caaaabe/vendor-orders/$pickupPart/cancel',
      ),
    );
    expect(
      find.descendant(
        of: find.byKey(const Key('vendor-order-$pickupPart')),
        matching: find.text('Cancelled'),
      ),
      findsOneWidget,
    );
    expect(find.byKey(const Key('cancel-$pickupPart')), findsNothing);
    expect(find.byKey(const Key('cancel-$deliveryPart')), findsOneWidget);
  });

  testWidgets('a delivered store order can be returned with a reason', (
    tester,
  ) async {
    final h = await pumpSignedIn(
      tester,
      configure: (b) => b.editOrder = (o) {
        final vo = (o['vendor_orders'] as List)
            .cast<Map<String, dynamic>>()
            .firstWhere((v) => v['uuid'] == deliveryPart);
        vo
          ..['status'] = 'delivered'
          ..['can_cancel'] = false
          ..['can_request_return'] = true
          ..['return_deadline'] = '2026-12-08T13:00:00Z';
        return o;
      },
    );
    await tapTab(tester, Icons.person_outline);
    await tester.tap(find.byKey(const Key('my-orders')));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Order TB-261205-RXSPG3'));
    await tester.pumpAndSettle();

    await reveal(
      tester,
      find.text('You can ask for a return until Dec 8, 2026 17:30'),
    );
    await tapKey(tester, 'return-$deliveryPart');
    final send = find.byKey(const Key('send-return'));
    await tester.enterText(find.byKey(const Key('return-reason')), 'bad');
    await tester.pump();
    expect(
      tester.widget<FilledButton>(send).onPressed,
      isNull,
    ); // at least 5 characters
    await tester.enterText(
      find.byKey(const Key('return-reason')),
      'The rice bag was torn',
    );
    await tester.pump();
    await tester.tap(send);
    await tester.pumpAndSettle();

    expect(lastBody(h.backend, 'POST', '/return'), {
      'reason': 'The rice bag was torn',
    });
    expect(
      find.descendant(
        of: find.byKey(const Key('vendor-order-$deliveryPart')),
        matching: find.text('Return requested'),
      ),
      findsOneWidget,
    );
  });

  testWidgets(
    'a store order on its way shows the courier and the delivery code',
    (tester) async {
      final h = await pumpSignedIn(
        tester,
        configure: (b) => b.editOrder = (o) {
          final vo = (o['vendor_orders'] as List)
              .cast<Map<String, dynamic>>()
              .firstWhere((v) => v['uuid'] == deliveryPart);
          vo
            ..['status'] = 'out_for_delivery'
            ..['can_cancel'] = false;
          return o;
        },
      );
      await tapTab(tester, Icons.person_outline);
      await tester.tap(find.byKey(const Key('my-orders')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('Order TB-261205-RXSPG3'));
      await tester.pumpAndSettle();

      // Recorded from the API (backend scenario 6): a TolBazar driver on the way.
      final recorded =
          fixture('en', 'tracking')['data'] as Map<String, dynamic>;
      await reveal(tester, find.byKey(const Key('delivery-code')));
      expect(find.text(recorded['delivery_code'] as String), findsOneWidget);
      expect(find.text('Your order is on the way'), findsOneWidget);
      expect(
        find.text('Karim is bringing your order · Motorcycle'),
        findsOneWidget,
      );
      // Only the delivery part is tracked; pickup parts never are.
      expect(
        h.backend.calls.where((c) => c.endsWith('/delivery')).single,
        endsWith('/vendor-orders/$deliveryPart/delivery'),
      );
    },
  );

  for (final code in ['ps', 'fa']) {
    testWidgets(
      '$code checkout and order screens: right to left, local digits, no overflow at 320 px',
      (tester) async {
        await pumpSignedIn(tester, locale: code, size: const Size(320, 780));
        await openCheckout(tester);
        expect(tester.takeException(), isNull);
        expect(
          Directionality.of(tester.element(find.byType(AppBar).last)),
          TextDirection.rtl,
        );
        await tapKey(tester, 'place-order');
        expect(tester.takeException(), isNull);
        expect(find.byKey(const Key('placed-banner')), findsOneWidget);
        await reveal(tester, find.text('421628'));
        // The pickup code is a code to read out, so it keeps Latin digits like the website.
        expect(find.text('421628'), findsOneWidget);
      },
    );
  }
}
