import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_customer/api/models.dart';

import 'support/fake_backend.dart';

/// Contract: every response recorded from the real API parses into the app's models
/// (the web client checks the same files with strict zod schemas).
void main() {
  for (final lang in ['en', 'ps']) {
    test('$lang fixtures parse', () {
      final products = ListingPage.fromJson(fixture(lang, 'products'));
      expect(products.data, isNotEmpty);
      expect(products.data.first.product, isNotNull);
      expect(products.data.first.price.current.amount, isA<int>());

      final p = ProductDetail.fromJson(
        fixture(lang, 'product')['data'] as Json,
      );
      expect(p.offers, isNotEmpty);
      expect(
        p.offers.first.product,
        isNull,
        reason: 'product page offers omit the product',
      );

      expect(
        Store.fromJson(fixture(lang, 'store')['data'] as Json).slug,
        'pamir-grocery',
      );
      expect(
        ListingPage.fromJson(fixture(lang, 'store-products')).total,
        greaterThan(0),
      );
      expect([
        for (final c in fixture(lang, 'categories')['data'] as List)
          Category.fromJson(c as Json),
      ], hasLength(13));
    });
  }

  test('cart, wishlist and auth fixtures parse', () {
    final cart = Cart.fromJson(fixture('en', 'cart')['data'] as Json);
    expect(
      cart.itemCount,
      cart.groups.expand((g) => g.items).fold<int>(0, (n, i) => n + i.qty),
    );
    expect(
      Cart.fromJson(fixture('en', 'cart-empty')['data'] as Json).isEmpty,
      isTrue,
    );
    final wishlist = [
      for (final w in fixture('en', 'wishlist')['data'] as List)
        WishlistItem.fromJson(w as Json),
    ];
    expect(wishlist.first.listing?.product, isNotNull);
    expect(
      OtpRequested.fromJson(fixture('en', 'otp-requested')['data'] as Json)
          .resendAfter,
      60,
    );
  });

  test('money stays in integer minor units', () {
    final o = ListingPage.fromJson(fixture('ps', 'products')).data.first;
    expect(o.price.current.amount % 1, 0);
    expect(o.price.current.formatted, startsWith('؋'));
  });
}
