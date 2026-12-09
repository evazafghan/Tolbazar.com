import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_customer/screens/auction_screen.dart';
import 'package:tolbazar_customer/screens/product_screen.dart';
import 'package:tolbazar_customer/screens/signin_screen.dart';

import 'checkout_test.dart' show pumpSignedIn, reveal;
import 'support/harness.dart';

// Ids in the recorded fixtures (web/packages/api-client/fixtures/en/*-vehicle.json).
const vehicleProduct = '01a2589d-892a-781c-9df6-8e4015055daf';

Future<void> openProduct(WidgetTester tester) async {
  ProductScreen.open(
    tester.element(find.byType(NavigationBar)),
    vehicleProduct,
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'enquiry-only vehicle: Pashto details, no cart, contact needs sign-in',
    (tester) async {
      final h = await pumpApp(
        tester,
        configure: (b) => b.productFixture = 'product-vehicle',
      );
      await openProduct(tester);
      expect(find.byIcon(Icons.add_shopping_cart), findsNothing);
      await reveal(tester, find.byKey(const Key('vertical-details')));
      expect(find.text('د موټر جزئیات'), findsOneWidget); // Vehicle details
      expect(find.text('Toyota'), findsOneWidget);
      expect(find.text('۲۰۱۵'), findsOneWidget); // year in Pashto digits
      expect(tester.takeException(), isNull); // no overflow

      await reveal(tester, find.byKey(const Key('contact-store-button')));
      await tester.tap(find.byKey(const Key('contact-store-button')));
      await tester.pumpAndSettle();
      expect(find.byType(SignInScreen), findsOneWidget);
      expect(h.backend.calls, isNot(contains(endsWith('/contact'))));
    },
  );

  testWidgets('signed in: the contact button shows the store phone', (
    tester,
  ) async {
    final h = await pumpSignedIn(
      tester,
      configure: (b) => b.productFixture = 'product-vehicle',
    );
    await openProduct(tester);
    expect(find.text('Vehicle details'), findsOneWidget);
    expect(find.text('120,000 km'), findsOneWidget);
    await reveal(tester, find.byKey(const Key('contact-store-button')));
    await tester.tap(find.byKey(const Key('contact-store-button')));
    await tester.pumpAndSettle();
    expect(h.backend.calls, contains('GET /products/$vehicleProduct/contact'));
    expect(find.text('Call Kabul Store'), findsOneWidget);
    expect(find.text('+93700000000'), findsOneWidget);
  });

  testWidgets('a plain product has no details and keeps Add to cart', (
    tester,
  ) async {
    await pumpApp(tester, locale: 'en');
    await openProduct(tester);
    expect(find.byKey(const Key('vertical-details')), findsNothing);
    expect(find.byKey(const Key('contact-store')), findsNothing);
    await reveal(tester, find.byIcon(Icons.add_shopping_cart));
    expect(find.byIcon(Icons.add_shopping_cart), findsOneWidget);
  });

  testWidgets('vehicle auction shows its details', (tester) async {
    await pumpApp(
      tester,
      locale: 'en',
      configure: (b) => b.auctionFixture = 'auction-vehicle',
    );
    AuctionScreen.open(
      tester.element(find.byType(NavigationBar)),
      '01a2589d-0000-7000-8000-000000000000',
    );
    await tester.pumpAndSettle();
    await reveal(tester, find.byKey(const Key('vertical-details')));
    expect(find.text('Vehicle details'), findsOneWidget);
    expect(find.text('Corolla'), findsOneWidget);
    expect(find.text('Automatic'), findsOneWidget);
  });
}
