import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_customer/screens/ratings_screen.dart';
import 'package:tolbazar_customer/screens/store_screen.dart';

import 'checkout_test.dart' show pumpSignedIn, reveal, tapKey;
import 'support/harness.dart';

// Ids in the recorded fixtures (web/packages/api-client/fixtures/en/*rating*.json).
const vendorOrder = '01a25888-963a-7410-abe2-1d74e6fbfc5f'; // Kabul Store order
const storeRating = '01a25888-9779-73d2-801c-78dd542361fb'; // 4/5, with a reply
const driverRating = '01a25888-979a-7c51-9430-4c91ef3180cf';

Future<void> openRatings(WidgetTester tester) async {
  await tapTab(tester, Icons.person_outline);
  await reveal(tester, find.byKey(const Key('account-ratings')));
  await tester.tap(find.byKey(const Key('account-ratings')));
  await tester.pumpAndSettle();
}

/// Scrolls the store page (a CustomScrollView) until [f] is built and visible.
Future<void> storeReveal(WidgetTester tester, Finder f) async {
  await tester.scrollUntilVisible(
    f,
    300,
    scrollable: find.byType(Scrollable).last,
  );
  await tester.pumpAndSettle();
}

Future<void> openStore(WidgetTester tester) async {
  StoreScreen.open(
    tester.element(find.byType(NavigationBar)),
    'store-ruyegfmy',
  );
  await tester.pumpAndSettle();
}

void main() {
  testWidgets(
    'Ratings: rate the store with topics and a comment; it leaves the to-rate list',
    (tester) async {
      final h = await pumpSignedIn(tester);
      await openRatings(tester);

      expect(find.text('Rate Kabul Store'), findsOneWidget);
      expect(find.text('Rate your courier Wahid'), findsOneWidget);
      expect(find.textContaining('Order TB-261209-2SH135-1'), findsNWidgets(2));
      // Ratings already given, with their status and the store's reply.
      await reveal(tester, find.byKey(const Key('my-rating-$storeRating')));
      expect(
        find.text('Thank you! We are adding staff for busy hours.'),
        findsOneWidget,
      );
      expect(find.text('Published'), findsNWidgets(2));

      await tapKey(tester, 'rate-open-store-$vendorOrder');
      // Nothing chosen: no request, a hint instead.
      await tester.tap(find.byKey(const Key('rating-submit')));
      await tester.pumpAndSettle();
      expect(find.text('Choose 1 to 5'), findsOneWidget);
      expect(h.backend.ratingBodies, isEmpty);

      await tester.tap(find.byKey(const Key('rating-overall-4')));
      await tester.pumpAndSettle();
      expect(find.text('4 out of 5'), findsOneWidget);
      await tester.tap(find.byKey(const Key('rating-topic-quality')));
      await tester.pumpAndSettle();
      await tester.tap(find.text('5 out of 5').last);
      await tester.pumpAndSettle();
      await tester.enterText(
        find.byKey(const Key('rating-comment')),
        '  Well packed.  ',
      );
      await tester.tap(find.byKey(const Key('rating-submit')));
      await tester.pumpAndSettle();

      expect(h.backend.ratingBodies.single, {
        'vendor_order': vendorOrder,
        'subject': 'store',
        'overall': 4,
        'scores': {'quality': 5},
        'comment': 'Well packed.',
      });
      expect(find.text('Thank you for your rating.'), findsOneWidget);
      expect(find.text('Rate Kabul Store'), findsNothing);
      expect(find.text('Rate your courier Wahid'), findsOneWidget);
    },
  );

  testWidgets('A refused comment keeps the form open with the reason', (
    tester,
  ) async {
    final h = await pumpSignedIn(
      tester,
      configure: (b) => b.ratingErrors.add('RATING_COMMENT_CONTACT'),
    );
    await openRatings(tester);
    await tapKey(tester, 'rate-open-driver-$vendorOrder');
    expect(find.text('Speed'), findsOneWidget);
    expect(find.text('Quality'), findsNothing);
    await tester.tap(find.byKey(const Key('rating-overall-5')));
    await tester.enterText(
      find.byKey(const Key('rating-comment')),
      'Call 0700 000 000',
    );
    await tester.tap(find.byKey(const Key('rating-submit')));
    await tester.pumpAndSettle();
    expect(
      find.text('Please remove phone numbers, links and e-mail addresses.'),
      findsOneWidget,
    );
    expect(find.byKey(const Key('rating-submit')), findsOneWidget);

    await tester.tap(find.byKey(const Key('rating-submit')));
    await tester.pumpAndSettle();
    expect(h.backend.ratingBodies.single['subject'], 'driver');
    expect(find.byKey(const Key('rating-submit')), findsNothing);
  });

  testWidgets('Editing a rating starts from what was given', (tester) async {
    final h = await pumpSignedIn(tester);
    await openRatings(tester);
    await tapKey(tester, 'edit-$storeRating');
    expect(
      find.descendant(
        of: find.byType(RatingSheet),
        matching: find.byIcon(Icons.star),
      ),
      findsNWidgets(4),
    );
    expect(
      tester
          .widget<TextField>(find.byKey(const Key('rating-comment')))
          .controller!
          .text,
      'Genuine product, but it took a while to prepare.',
    );
    await tester.tap(find.byKey(const Key('rating-overall-5')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('rating-submit')));
    await tester.pumpAndSettle();
    expect(h.backend.ratingEdits.single, {
      'overall': 5,
      'scores': {
        'quality': 5,
        'communication': 4,
        'packaging': 4,
        'preparation': 3,
      },
      'comment': 'Genuine product, but it took a while to prepare.',
    });
    expect(h.backend.ratingBodies, isEmpty);
    expect(find.byKey(const Key('edit-$driverRating')), findsOneWidget);
  });

  testWidgets('A store shows its rating summary, ratings and a report action', (
    tester,
  ) async {
    final h = await pumpSignedIn(tester);
    await openStore(tester);
    await storeReveal(tester, find.byKey(const Key('rating-summary')));
    expect(find.text('4 out of 5'), findsWidgets);
    expect(find.text('Preparation time'), findsOneWidget);
    await storeReveal(tester, find.byKey(const Key('report-$storeRating')));
    expect(find.text('Ahmad K.'), findsOneWidget);
    expect(
      find.text('Thank you! We are adding staff for busy hours.'),
      findsOneWidget,
    );

    await tester.tap(find.byKey(const Key('report-$storeRating')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('report-reason-spam')));
    await tester.pumpAndSettle();
    await tester.tap(find.byKey(const Key('report-send')));
    await tester.pumpAndSettle();
    expect(h.backend.ratingReports, ['spam']);
    expect(find.text('Thank you. TolBazar will check it.'), findsOneWidget);
  });

  testWidgets('Ratings in Pashto are right-to-left and fit 320 px', (
    tester,
  ) async {
    await pumpSignedIn(tester, locale: 'ps', size: const Size(320, 640));
    await openRatings(tester);
    expect(
      Directionality.of(tester.element(find.byKey(const Key('ratings-list')))),
      TextDirection.rtl,
    );
    expect(tester.takeException(), isNull);
    await tapKey(tester, 'rate-open-store-$vendorOrder');
    expect(tester.takeException(), isNull);
    // Stars keep their score order, left to right, in every locale.
    expect(
      tester.getCenter(find.byKey(const Key('rating-overall-1'))).dx,
      lessThan(tester.getCenter(find.byKey(const Key('rating-overall-5'))).dx),
    );
  });
}
