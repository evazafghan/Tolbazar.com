import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:tolbazar_driver/screens/job_screen.dart';

import 'support/fake_backend.dart';
import 'support/harness.dart';

void main() {
  group('sign-in', () {
    testWidgets('an approved driver signs in with the driver app and lands on home', (tester) async {
      final h = await pumpApp(tester, signedIn: false);
      await tester.enterText(find.byKey(const Key('phone')), '0700000009');
      await tester.tap(find.text('Send code'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('code')), correctOtp);
      await tester.tap(find.text('Verify and sign in'));
      await tester.pumpAndSettle();

      expect(h.backend.bodyOf('POST /auth/otp/verify')['device']['app'], 'driver');
      expect(h.storage.values['token'], 'driver-token');
      expect(find.byKey(const Key('home')), findsOneWidget);
      expect(find.text('Offline'), findsOneWidget);
    });

    testWidgets('a number that is not a driver is told how to become one', (tester) async {
      final h = await pumpApp(tester, signedIn: false, backend: FakeBackend(who: Who.customer));
      await tester.enterText(find.byKey(const Key('phone')), '0700000009');
      await tester.tap(find.text('Send code'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byKey(const Key('code')), correctOtp);
      await tester.tap(find.text('Verify and sign in'));
      await tester.pumpAndSettle();

      expect(find.textContaining('not an approved driver'), findsOneWidget);
      expect(h.storage.values['token'], isNull);
    });

    testWidgets('signing out goes offline and forgets the token', (tester) async {
      final b = FakeBackend()..online = true;
      final h = await pumpApp(tester, backend: b);
      await tapKey(tester, 'menu');
      await tester.tap(find.text('Sign out'));
      await tester.pumpAndSettle();
      expect(b.online, isFalse);
      expect(b.calls, contains('POST /auth/logout'));
      expect(h.storage.values['token'], isNull);
      expect(find.byKey(const Key('signin')), findsOneWidget);
    });
  });

  group('offers', () {
    testWidgets('going online reports the position first, then shows offers', (tester) async {
      final h = await pumpApp(tester);
      await tapKey(tester, 'online');

      final calls = h.backend.calls.toList();
      expect(calls.indexOf('POST /driver/locations'), lessThan(calls.indexOf('POST /driver/availability')));
      final point = (h.backend.bodyOf('POST /driver/locations')['points'] as List).single as Map;
      expect(point['lat'], 34.52);
      expect(find.text('Online'), findsOneWidget);
      expect(find.text('Kabul Fresh'), findsOneWidget);
      expect(find.text('You earn 85 AFN'), findsOneWidget);
      expect(find.text('Collect 1500 AFN in cash'), findsOneWidget);
      expect(find.textContaining('Trip 4.2 km'), findsOneWidget);
    });

    testWidgets('without location access the driver stays offline', (tester) async {
      final h = await pumpApp(tester, location: FakeLocation(null));
      await tapKey(tester, 'online');
      expect(h.backend.calls, isNot(contains('POST /driver/availability')));
      expect(find.text('Offline'), findsOneWidget);
      expect(find.byType(SnackBar), findsOneWidget);
    });

    testWidgets('declining removes the offer and tells the server', (tester) async {
      final h = await pumpApp(tester, backend: FakeBackend()..online = true);
      await tapKey(tester, 'decline-$offerUuid');
      expect(h.backend.calls, contains('POST /driver/offers/$offerUuid/reject'));
      expect(find.byKey(const Key('accept-$offerUuid')), findsNothing);
    });

    testWidgets('a job another driver took shows a clear message', (tester) async {
      final b = FakeBackend()
        ..online = true
        ..acceptError = 'OFFER_TAKEN';
      await pumpApp(tester, backend: b);
      await tapKey(tester, 'accept-$offerUuid');
      expect(find.textContaining('Another driver'), findsOneWidget);
      expect(find.byType(JobScreen), findsNothing);
    });
  });

  group('delivery', () {
    Future<Harness> acceptJob(WidgetTester tester, {String locale = 'en', Size? size}) async {
      final h = await pumpApp(
        tester,
        locale: locale,
        size: size ?? const Size(412, 915),
        backend: FakeBackend()..online = true,
      );
      await tapKey(tester, 'accept-$offerUuid');
      expect(find.byType(JobScreen), findsOneWidget);
      await dismissToasts(tester);
      return h;
    }

    testWidgets('accept → picked up → wrong code → right code → delivered', (tester) async {
      final h = await acceptJob(tester);
      // The assigned courier sees the recipient and the exact drop-off.
      expect(find.text('Ahmad'), findsOneWidget);
      expect(find.text('Near the blue mosque'), findsOneWidget);

      await tapKey(tester, 'arrived-pickup');
      await tapKey(tester, 'picked-up');
      expect(find.byKey(const Key('delivery-code')), findsOneWidget);

      await tester.enterText(find.byKey(const Key('delivery-code')), '000000');
      await tapKey(tester, 'deliver');
      expect(find.text('Wrong code. Tries left: 4'), findsOneWidget);

      await tester.enterText(find.byKey(const Key('delivery-code')), correctDeliveryCode);
      await tapKey(tester, 'deliver');
      expect(h.backend.bodyOf('POST /driver/jobs/$jobUuid/deliver')['code'], correctDeliveryCode);
      expect(find.byType(JobScreen), findsNothing);
      expect(h.session.jobs, isEmpty);
      expect(h.backend.calls, contains('POST /driver/jobs/$jobUuid/arrived-pickup'));
    });

    testWidgets('a failed delivery needs a reason', (tester) async {
      final h = await acceptJob(tester);
      await tapKey(tester, 'picked-up');
      await tapKey(tester, 'fail');
      final confirm = find.byKey(const Key('fail-confirm'));
      expect(tester.widget<FilledButton>(confirm).onPressed, isNull);
      await tapKey(tester, 'reason-customer_unreachable');
      await tapKey(tester, 'fail-confirm');
      expect(h.backend.bodyOf('POST /driver/jobs/$jobUuid/fail')['reason_code'], 'customer_unreachable');
      expect(find.byType(JobScreen), findsNothing);
    });

    testWidgets('releasing before pickup hands the job back', (tester) async {
      final h = await acceptJob(tester);
      await tapKey(tester, 'release');
      expect(h.backend.calls, contains('POST /driver/jobs/$jobUuid/release'));
      expect(find.byType(JobScreen), findsNothing);
      expect(h.session.jobs, isEmpty);
    });
  });

  testWidgets('a store driver sees their store and assignments, not the online switch', (tester) async {
    final b = FakeBackend(who: Who.vendor)..jobStatus = 'assigned';
    final h = await pumpApp(tester, backend: b);
    expect(find.text('Driver for Kabul Fresh'), findsOneWidget);
    expect(find.byKey(const Key('online')), findsNothing);
    expect(h.backend.calls, isNot(contains('GET /driver/offers')));
    await tapKey(tester, 'job-$jobUuid');
    expect(find.byType(JobScreen), findsOneWidget);
    expect(find.text('Your earning'), findsNothing);
    await tester.pageBack();
    await tester.pumpAndSettle();
    await tapKey(tester, 'menu');
    expect(find.text('Earnings'), findsNothing);
  });

  testWidgets('a suspended driver can sign in but cannot go online', (tester) async {
    await pumpApp(tester, backend: FakeBackend()..driverStatus = 'suspended');
    expect(find.byKey(const Key('online')), findsNothing);
    expect(find.byType(Text).evaluate().length, greaterThan(1));
  });

  testWidgets('earnings show what is waiting for payout', (tester) async {
    await pumpApp(tester);
    await tapKey(tester, 'menu');
    await tester.tap(find.text('Earnings'));
    await tester.pumpAndSettle();
    expect(find.text('Waiting for payout'), findsOneWidget);
    expect(find.text('Deliveries: 1'), findsOneWidget);
    expect(find.text('85 AFN'), findsWidgets);
  });

  for (final locale in ['ps', 'fa']) {
    testWidgets('$locale: right-to-left at 320 px without overflow', (tester) async {
      final h = await pumpApp(
        tester,
        locale: locale,
        size: const Size(320, 640),
        backend: FakeBackend()..online = true,
      );
      expect(Directionality.of(tester.element(find.byKey(const Key('home')))), TextDirection.rtl);
      expect(tester.takeException(), isNull);
      await tapKey(tester, 'accept-$offerUuid');
      await dismissToasts(tester);
      await tapKey(tester, 'picked-up');
      expect(tester.takeException(), isNull);
      expect(h.backend.requests.last.headers['Accept-Language'], locale);
    });
  }
}
