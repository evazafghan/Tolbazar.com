import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';

import 'checkout_test.dart'
    show lastBody, openCheckout, pumpSignedIn, reveal, tapKey;
import 'support/harness.dart';

// Ids in the recorded fixtures (web/packages/api-client/fixtures/en/star-*.json, coupons.json).
const reward50 =
    '01a25587-706b-7b99-b92c-e25001f18ceb'; // 50 Stars, 100 AFN off
const reward400 = '01a25587-707e-7e10-8625-f61cc23ab616'; // 400 Stars
const rewardOut = '01a25587-708e-71f3-8195-b3f5bb2c574d'; // out of stock
const issuedCoupon = '01a25587-7104-72a3-9c46-6755ab917802'; // TB-KAGR-P3ZQ

Future<void> openStars(WidgetTester tester) async {
  await tapTab(tester, Icons.person_outline);
  await tester.tap(find.byKey(const Key('account-stars')));
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'Stars: balance, expiring notice, rewards, redeem with an idempotency key, coupon appears',
    (tester) async {
      final h = await pumpSignedIn(tester);
      await openStars(tester);

      expect(
        tester.widget<Text>(find.byKey(const Key('stars-available'))).data,
        '80',
      );
      expect(find.byKey(const Key('stars-expiring')), findsOneWidget);
      expect(find.textContaining('30 Stars'), findsWidgets);
      // Not enough Stars for 400, and an out-of-stock reward: no redeem button for either.
      await reveal(tester, find.byKey(const Key('star-reward-$rewardOut')));
      expect(find.byKey(const Key('redeem-$reward400')), findsNothing);
      expect(find.byKey(const Key('redeem-$rewardOut')), findsNothing);
      expect(find.text('All gone'), findsOneWidget);
      // The coupon the redemption will issue is not there yet.
      expect(find.byKey(const Key('coupon-$issuedCoupon')), findsNothing);

      // A lost response: the retry sends the same key, so Stars are never spent twice.
      h.backend.redeemErrors.add('NETWORK');
      await reveal(tester, find.byKey(const Key('redeem-$reward50')), up: true);
      await tapKey(tester, 'redeem-$reward50');
      expect(h.backend.redeemed, isFalse);
      await tapKey(tester, 'redeem-$reward50');
      expect(h.backend.redeemed, isTrue);
      expect(h.backend.redeemKeys, hasLength(2));
      expect(h.backend.redeemKeys.first, isNotEmpty);
      expect(h.backend.redeemKeys.last, h.backend.redeemKeys.first);
      expect(find.textContaining('TB-KAGR-P3ZQ'), findsWidgets);

      // Reloaded: fewer Stars, and the new coupon is listed.
      await tester.pumpAndSettle();
      expect(
        tester.widget<Text>(find.byKey(const Key('stars-available'))).data,
        '30',
      );
      await reveal(tester, find.byKey(const Key('coupon-$issuedCoupon')));
      expect(find.byKey(const Key('coupon-$issuedCoupon')), findsOneWidget);
    },
  );

  testWidgets(
    'Stars: a refused redemption shows the reason and a new attempt uses a new key',
    (tester) async {
      final h = await pumpSignedIn(tester);
      await openStars(tester);
      h.backend.redeemErrors.add('STARS_INSUFFICIENT');
      await tapKey(tester, 'redeem-$reward50');
      expect(
        find.text("You don't have enough Stars for this."),
        findsOneWidget,
      );
      await tapKey(tester, 'redeem-$reward50');
      expect(h.backend.redeemKeys, hasLength(2));
      expect(h.backend.redeemKeys.last, isNot(h.backend.redeemKeys.first));
    },
  );

  testWidgets('Stars: history pages with "Show more"', (tester) async {
    final h = await pumpSignedIn(tester);
    await openStars(tester);
    await tapKey(tester, 'stars-more');
    expect(
      h.backend.requests.last.url.queryParameters['cursor'],
      '01a25587-0000-7000-8000-00000000c0de',
    );
    expect(find.byKey(const Key('stars-more')), findsNothing);
  });

  testWidgets(
    'checkout: apply a Stars coupon, see the discount, remove it again',
    (tester) async {
      // The customer holds the coupon the recorded redemption issued.
      final h = await pumpSignedIn(tester, configure: (b) => b.redeemed = true);
      await openCheckout(tester);
      expect(lastBody(h.backend, 'POST', '/checkout/quote')['coupon'], isNull);
      expect(find.byKey(const Key('checkout-stars-discount')), findsNothing);

      await tapKey(tester, 'coupon-$issuedCoupon');
      expect(
        lastBody(h.backend, 'POST', '/checkout/quote')['coupon'],
        issuedCoupon,
      );
      await reveal(tester, find.byKey(const Key('checkout-stars-discount')));
      expect(find.textContaining('100'), findsWidgets);

      await tapKey(tester, 'coupon-none');
      expect(lastBody(h.backend, 'POST', '/checkout/quote')['coupon'], isNull);
      expect(find.byKey(const Key('checkout-stars-discount')), findsNothing);
    },
  );

  testWidgets(
    'checkout: a coupon that cannot be used explains why and blocks placing',
    (tester) async {
      final h = await pumpSignedIn(
        tester,
        configure: (b) => b
          ..redeemed = true
          ..couponIssue = 'COUPON_MIN_ORDER',
      );
      await openCheckout(tester);
      await tapKey(tester, 'coupon-$issuedCoupon');
      await reveal(tester, find.byKey(const Key('coupon-issue')));
      expect(find.textContaining('AFN'), findsWidgets);
      await reveal(tester, find.byKey(const Key('place-order')));
      expect(
        tester
            .widget<FilledButton>(find.byKey(const Key('place-order')))
            .onPressed,
        isNull,
      );
      // Fixed by choosing another coupon, not in the cart.
      expect(find.text('Change your cart'), findsNothing);
      expect(h.backend.calls, isNot(contains('POST /orders')));
    },
  );

  testWidgets('Stars screen in Dari is right-to-left and fits 320 px', (
    tester,
  ) async {
    await pumpSignedIn(tester, locale: 'fa', size: const Size(320, 640));
    await openStars(tester);
    expect(
      Directionality.of(tester.element(find.byKey(const Key('stars-list')))),
      TextDirection.rtl,
    );
    expect(tester.takeException(), isNull);
    await reveal(tester, find.byKey(const Key('stars-more')));
    expect(tester.takeException(), isNull);
  });
}
