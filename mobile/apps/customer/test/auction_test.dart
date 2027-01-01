import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_customer/api/auction_models.dart';
import 'package:tolbazar_customer/widgets/auction_widgets.dart';

import 'support/fake_backend.dart';
import 'support/harness.dart';

// Ids in the recorded fixtures (web/packages/api-client/fixtures/en/auction*.json).
const auctionId = '01a253ed-c2a6-7e24-bded-770e2934976e';
const txId = '01a253ed-c6f0-7b58-b528-1fd01f150344';
const signedIn = {'token': 'test-token', 'phone': '+93790000001'};

Future<void> openAuctions(WidgetTester tester) async {
  await tester.tap(find.byKey(const Key('open-auctions')));
  await tester.pumpAndSettle();
}

Future<void> openAuction(WidgetTester tester) async {
  await openAuctions(tester);
  await tester.tap(find.byKey(const Key('auction-$auctionId')));
  await tester.pumpAndSettle();
}

/// Scrolls the top screen's list until [f] is built and visible.
Future<void> reveal(WidgetTester tester, Finder f) async {
  for (var i = 0; i < 30 && f.evaluate().isEmpty; i++) {
    await tester.drag(find.byType(Scrollable).last, const Offset(0, -300));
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

Iterable<dynamic> bidRequests(FakeBackend b) =>
    b.requests.where((r) => r.method == 'POST' && r.url.path.endsWith('/bids'));

void main() {
  group('helpers', () {
    test(
      'AFN typed with Latin, Persian or Arabic digits becomes minor units',
      () {
        expect(parseAfn('1200'), 120000);
        expect(parseAfn('۱۲۰۰'), 120000);
        expect(parseAfn('١٬٢٠٠'), 120000);
        expect(parseAfn(' 1,200 '), 120000);
        expect(parseAfn('0'), isNull);
        expect(parseAfn('12.5'), isNull);
        expect(parseAfn('1234567890'), isNull);
      },
    );

    test('time left splits like the website', () {
      final now = DateTime.utc(2026, 12, 8);
      expect(timeLeft(now.subtract(const Duration(seconds: 1)), now), isNull);
      final t = timeLeft(
        now.add(const Duration(days: 2, hours: 3, minutes: 4, seconds: 5)),
        now,
      )!;
      expect((t.days, t.hours, t.minutes, t.seconds), (2, 3, 4, 5));
    });

    test('recorded auction responses parse', () {
      final a = Auction.fromJson(
        fixture('en', 'auction')['data'] as Map<String, dynamic>,
      );
      expect(a.status, 'live');
      expect(a.minimumBid!.amount, 110000);
      expect(a.hasReserve && !a.reserveMet, isTrue);
      expect(a.antiSnipingWindow, 120);
      final mine = Auction.fromJson(
        (fixture('en', 'my-auction-bids')['data'] as List).first
            as Map<String, dynamic>,
      );
      expect(mine.myHighestBid!.amount, 100000);
      final seller = AuctionTransaction.fromJson(
        (fixture('en', 'auction-transactions-seller')['data'] as List).first
            as Map<String, dynamic>,
      );
      expect(seller.isSeller && seller.commission != null, isTrue);
      final bid = AuctionBid.fromJson(
        (fixture('en', 'auction-bids')['data'] as List).first
            as Map<String, dynamic>,
      );
      expect(bid.bidderNumber, 2);
    });
  });

  testWidgets(
    'guests browse live auctions in Pashto and are asked to sign in to bid',
    (tester) async {
      final h = await pumpApp(tester);
      await openAuctions(tester);
      expect(find.text('لیلامونه'), findsWidgets);
      expect(find.byKey(const Key('auction-$auctionId')), findsOneWidget);
      expect(h.backend.calls, contains('GET /auctions'));
      // Pashto digits in the countdown (23 h 33 min left at the pinned clock).
      expect(find.textContaining('۲۳'), findsWidgets);

      await tester.tap(find.byKey(const Key('auction-$auctionId')));
      await tester.pumpAndSettle();
      expect(find.byKey(const Key('signin-to-bid')), findsOneWidget);
      expect(find.byKey(const Key('bid-amount')), findsNothing);
      expect(tester.takeException(), isNull);
    },
  );

  testWidgets(
    'a customer bids in Dari digits; a dropped connection is retried with the same Idempotency-Key',
    (tester) async {
      final h = await pumpApp(
        tester,
        locale: 'en',
        saved: signedIn,
        configure: (b) => b.bidErrors.add('NETWORK'),
      );
      await openAuction(tester);
      expect(find.text('AFN\u00a01,050'), findsWidgets);
      expect(find.text('Reserve price not met yet'), findsOneWidget);

      // Below the minimum: explained locally, nothing sent.
      await reveal(tester, find.byKey(const Key('bid-amount')));
      await tester.enterText(find.byKey(const Key('bid-amount')), '1000');
      await tapKey(tester, 'place-bid');
      expect(find.text('Minimum bid: AFN\u00a01,100'), findsWidgets);
      expect(bidRequests(h.backend), isEmpty);

      await tester.enterText(find.byKey(const Key('bid-amount')), '۱۲۰۰');
      await tapKey(tester, 'place-bid');
      expect(
        find.text("You're offline. Showing what we have."),
        findsOneWidget,
      );

      await tapKey(tester, 'place-bid');
      expect(
        find.text('Your bid is in. You are the highest bidder.'),
        findsOneWidget,
      );
      await reveal(tester, find.text('You are the highest bidder'));
      expect(find.byKey(const Key('bid-amount')), findsNothing);

      final sent = bidRequests(h.backend).toList();
      expect(sent, hasLength(2));
      expect(jsonDecode(sent.last.body as String), {'amount': 120000});
      final keys = sent.map((r) => r.headers['Idempotency-Key']).toSet();
      expect(keys, hasLength(1));
      expect(keys.single, matches(RegExp(r'^bid-[0-9a-f]{32}$')));
    },
  );

  testWidgets(
    'someone else bid first: the message explains it and the auction reloads',
    (tester) async {
      final h = await pumpApp(
        tester,
        locale: 'en',
        saved: signedIn,
        configure: (b) => b.bidErrors.add('BID_BELOW_MINIMUM'),
      );
      await openAuction(tester);
      final loads = h.backend.calls
          .where((c) => c == 'GET /auctions/$auctionId')
          .length;
      await reveal(tester, find.byKey(const Key('bid-amount')));
      await tester.enterText(find.byKey(const Key('bid-amount')), '1100');
      await tapKey(tester, 'place-bid');
      expect(
        find.text('Someone bid first. Bid at least the new minimum.'),
        findsOneWidget,
      );
      expect(
        h.backend.calls.where((c) => c == 'GET /auctions/$auctionId').length,
        loads + 1,
      );
    },
  );

  testWidgets('an outbid customer is told so above the bid field', (
    tester,
  ) async {
    await pumpApp(
      tester,
      locale: 'en',
      saved: signedIn,
      configure: (b) => b.hasBid = true,
    );
    await openAuction(tester);
    await reveal(tester, find.byKey(const Key('bid-amount')));
    expect(find.byKey(const Key('outbid')), findsOneWidget);
    expect(find.text('Outbid'), findsOneWidget);
  });

  testWidgets('a customer who never bid sees no outbid note', (tester) async {
    await pumpApp(tester, locale: 'en', saved: signedIn);
    await openAuction(tester);
    await reveal(tester, find.byKey(const Key('bid-amount')));
    expect(find.byKey(const Key('outbid')), findsNothing);
  });

  testWidgets('watch toggle, masked bid history and the seller page', (
    tester,
  ) async {
    final h = await pumpApp(tester, locale: 'en', saved: signedIn);
    await openAuction(tester);
    final watch = find.byKey(const Key('watch-auction'));
    expect(tester.widget<IconButton>(watch).isSelected, isTrue);
    await tester.tap(watch);
    await tester.pumpAndSettle();
    expect(
      h.backend.calls,
      contains('DELETE /me/watchlist/auctions/$auctionId'),
    );
    expect(tester.widget<IconButton>(watch).isSelected, isFalse);

    await reveal(tester, find.text('Bidder 2'));
    expect(find.text('You'), findsOneWidget);

    await tapKey(tester, 'auction-seller');
    expect(find.text('Karim Shop'), findsWidgets);
    expect(find.text('2 live auctions'), findsOneWidget);
  });

  testWidgets(
    'My auctions: bids show outbid, the buyer confirms receipt and reports a problem',
    (tester) async {
      final h = await pumpApp(tester, locale: 'en', saved: signedIn);
      await tapTab(tester, Icons.person_outline);
      await tester.tap(find.byKey(const Key('account-my-auctions')));
      await tester.pumpAndSettle();
      expect(find.text('Your highest bid: AFN\u00a01,000'), findsOneWidget);
      expect(find.text('Outbid'), findsOneWidget);

      await tester.tap(find.byKey(const Key('my-tab-won')));
      await tester.pumpAndSettle();
      expect(
        find.text('Pay AFN\u00a01,300 in cash at handover.'),
        findsOneWidget,
      );
      expect(find.text('+93700000000'), findsOneWidget);

      await tester.tap(find.byKey(const Key('tx-dispute')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('reason-damaged')));
      await tester.enterText(
        find.byKey(const Key('dispute-description')),
        'Screen is cracked',
      );
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('dispute-send')));
      await tester.pumpAndSettle();
      final sent = h.backend.requests.lastWhere(
        (r) => r.url.path.endsWith('/dispute'),
      );
      expect(jsonDecode(sent.body), {
        'reason': 'damaged',
        'description': 'Screen is cracked',
      });
      expect(find.text('Problem reported'), findsOneWidget);
      expect(
        find.text('A TolBazar moderator is looking at your report.'),
        findsOneWidget,
      );
      expect(find.byKey(const Key('tx-confirm')), findsNothing);
    },
  );

  testWidgets(
    'the seller marks the item handed over (pickup is the only option)',
    (tester) async {
      final h = await pumpApp(tester, locale: 'en', saved: signedIn);
      await tapTab(tester, Icons.person_outline);
      await tester.tap(find.byKey(const Key('account-my-auctions')));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('my-tab-sold')));
      await tester.pumpAndSettle();
      expect(
        find.text('Receive AFN\u00a01,300 in cash at handover.'),
        findsOneWidget,
      );
      // Payment is not yet due, so no "buyer did not come" yet.
      expect(find.byKey(const Key('tx-no-show')), findsNothing);
      await tester.tap(find.byKey(const Key('tx-handed-over')));
      await tester.pumpAndSettle();
      final sent = h.backend.requests.lastWhere(
        (r) => r.url.path.endsWith('/handed-over'),
      );
      expect(
        sent.url.path,
        endsWith('/me/auction-transactions/$txId/handed-over'),
      );
      expect(jsonDecode(sent.body), {'method': 'pickup'});
      expect(find.textContaining('Handed over'), findsOneWidget);
      expect(find.byKey(const Key('tx-handed-over')), findsNothing);
    },
  );

  for (final code in ['ps', 'fa']) {
    testWidgets('$code auction screens: right to left, no overflow at 320 px', (
      tester,
    ) async {
      await pumpApp(
        tester,
        locale: code,
        saved: signedIn,
        size: const Size(320, 780),
      );
      await openAuction(tester);
      expect(
        Directionality.of(
          tester.element(find.byKey(const Key('auction-price'))),
        ),
        TextDirection.rtl,
      );
      expect(tester.takeException(), isNull);
      await reveal(tester, find.byKey(const Key('auction-seller')));
      expect(tester.takeException(), isNull);
      await tester.tap(find.byType(BackButton));
      await tester.pumpAndSettle();
      await tester.tap(find.byKey(const Key('my-auctions')));
      await tester.pumpAndSettle();
      for (final tab in ['watching', 'won', 'sold']) {
        await tester.tap(find.byKey(Key('my-tab-$tab')));
        await tester.pumpAndSettle();
        expect(tester.takeException(), isNull, reason: tab);
      }
    });
  }
}
