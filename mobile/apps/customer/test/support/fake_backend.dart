// TEST ONLY. A fake /api/v1 that answers with responses recorded from the real API
// (web/packages/api-client/fixtures, `pnpm record-fixtures`), the same files the web
// contract tests parse, so the app and the website are tested against identical data.
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:tolbazar_customer/state/session_storage.dart';

const fixturesDir = '../../../web/packages/api-client/fixtures';
const correctCode = '123456';

Map<String, dynamic> fixture(String locale, String name) {
  final localized = File('$fixturesDir/$locale/$name.json');
  final file = localized.existsSync()
      ? localized
      : File('$fixturesDir/en/$name.json');
  return jsonDecode(file.readAsStringSync()) as Map<String, dynamic>;
}

class FakeBackend {
  final requests = <http.Request>[];
  bool cartHasItems = false;

  /// Recorded product and auction detail responses to serve (e.g. `product-vehicle`).
  String productFixture = 'product';
  String auctionFixture = 'auction';

  /// Replaces the recorded cart (e.g. to test a store's minimum order).
  Map<String, dynamic> Function(Map<String, dynamic> cart)? editCart;

  /// Saved delivery addresses (starts with the recorded one).
  late final addresses = <Map<String, dynamic>>[
    for (final a in fixture('en', 'addresses')['data'] as List)
      a as Map<String, dynamic>,
  ];

  /// The next POST /orders answers with this problem code (409) instead of the order.
  String? placeError;

  /// Store orders the customer cancelled or asked to return.
  final cancelled = <String>{};
  final returnRequested = <String>{};

  /// Changes the recorded order before it is served (e.g. a delivered store order).
  Map<String, dynamic> Function(Map<String, dynamic> order)? editOrder;

  Map<String, dynamic> _order() {
    var o = fixture('en', 'order')['data'] as Map<String, dynamic>;
    if (editOrder != null) o = editOrder!(o);
    for (final vo in o['vendor_orders'] as List) {
      final v = vo as Map<String, dynamic>;
      if (cancelled.contains(v['uuid'])) {
        v
          ..['status'] = 'cancelled'
          ..['can_cancel'] = false;
      }
      if (returnRequested.contains(v['uuid'])) {
        v
          ..['status'] = 'return_requested'
          ..['can_request_return'] = false;
      }
    }
    return o;
  }

  // Auctions
  /// The next bid fails: a problem code (409), or NETWORK for no response at all.
  final bidErrors = <String>[];
  bool leading = false;

  /// The customer bid earlier (with [leading] false: outbid).
  bool hasBid = false;
  bool watching = true;

  /// Auction transactions after the customer's steps (uuid → status changes).
  final txActions = <String>[];

  Map<String, dynamic> _auction({required bool signedIn}) {
    final a = Map<String, dynamic>.from(
      fixture('en', auctionFixture)['data'] as Map<String, dynamic>,
    );
    if (leading) {
      final placed =
          (fixture('en', 'bid-placed')['data']
                  as Map<String, dynamic>)['auction']
              as Map<String, dynamic>;
      a.addAll(placed);
    }
    if (!signedIn) {
      a.remove('viewer');
    } else if (a['viewer'] != null) {
      a['viewer'] = {
        ...a['viewer'] as Map<String, dynamic>,
        'is_leading': leading,
        'has_bid': hasBid || leading,
        'watching': watching,
      };
    }
    return a;
  }

  Map<String, dynamic> _transactions(String role) {
    final t = fixture(
      'en',
      role == 'seller' ? 'auction-transactions-seller' : 'auction-transactions',
    );
    for (final x in t['data'] as List) {
      final tx = x as Map<String, dynamic>;
      for (final action in txActions) {
        switch (action) {
          case 'handed-over' when role == 'seller':
            tx
              ..['handed_over_at'] = '2026-12-08T06:00:00Z'
              ..['fulfillment_method'] = 'pickup';
          case 'confirm-received' when role == 'buyer':
            tx
              ..['status'] = 'completed'
              ..['completed_at'] = '2026-12-08T06:00:00Z';
          case 'dispute' when role == 'buyer':
            tx
              ..['status'] = 'disputed'
              ..['dispute'] = {
                'uuid': '01a253ed-0000-7000-8000-000000000099',
                'status': 'open',
                'reason': 'damaged',
                'description': 'Screen is cracked',
                'resolution': null,
                'resolved_at': null,
              };
        }
      }
    }
    return t;
  }

  // Stars (loyalty points)
  /// The next redemption fails: a problem code (409), or NETWORK for no response at all.
  final redeemErrors = <String>[];
  final redeemKeys = <String>[];

  /// Ratings: bodies sent to POST /ratings and PATCH /ratings/{uuid}, reports, and
  /// codes to refuse the next rating with (e.g. RATING_COMMENT_CONTACT).
  final ratingBodies = <Map<String, dynamic>>[];
  final ratingEdits = <Map<String, dynamic>>[];
  final ratingReports = <String>[];
  final ratingErrors = <String>[];

  /// "vendorOrder/subject" already rated in this run.
  final rated = <String>{};
  bool redeemed = false;

  /// A coupon issue to report on the quote (e.g. COUPON_MIN_ORDER).
  String? couponIssue;

  Map<String, dynamic> _quote(Map<String, dynamic> body) {
    if (body['coupon'] == null) return fixture('en', 'quote');
    final q = fixture('en', 'quote-coupon');
    final data = q['data'] as Map<String, dynamic>;
    final coupon = data['coupon'] as Map<String, dynamic>;
    coupon['uuid'] = body['coupon'];
    if (couponIssue != null) {
      final plain = fixture('en', 'quote')['data'] as Map<String, dynamic>;
      data
        ..['totals'] = plain['totals']
        ..['groups'] = plain['groups']
        ..['placeable'] = false
        ..['issues'] = [couponIssue];
      coupon
        ..['issue'] = couponIssue
        ..['discount'] = {
          'amount': 0,
          'currency': 'AFN',
          'formatted': 'AFN\u00a00',
        };
    }
    return q;
  }

  /// The recorded coupons; the one the recorded redemption issued appears once redeemed.
  Map<String, dynamic> _coupons({required bool usable}) {
    final issued =
        ((fixture('en', 'star-redemption')['data']
                as Map<String, dynamic>)['coupon']
            as Map<String, dynamic>)['uuid'];
    final list = [
      for (final c in fixture('en', 'coupons')['data'] as List)
        if (redeemed || (c as Map<String, dynamic>)['uuid'] != issued)
          c as Map<String, dynamic>,
    ];
    return {
      'data': usable
          ? list.where((c) => c['status'] == 'issued').toList()
          : list,
    };
  }

  late final client = MockClient((req) async {
    requests.add(req);
    if (req.method == 'POST' &&
        req.url.path.endsWith('/stars/redemptions') &&
        redeemErrors.isNotEmpty &&
        redeemErrors.first == 'NETWORK') {
      redeemErrors.removeAt(0);
      redeemKeys.add(req.headers['Idempotency-Key'] ?? '');
      throw Exception('connection reset');
    }
    if (req.method == 'POST' &&
        req.url.path.endsWith('/bids') &&
        bidErrors.isNotEmpty &&
        bidErrors.first == 'NETWORK') {
      bidErrors.removeAt(0);
      throw Exception('connection reset');
    }
    return _handle(req);
  });

  Iterable<String> get calls => requests.map(
    (r) => '${r.method} ${r.url.path.replaceFirst('/api/v1', '')}',
  );

  http.Response _json(Object body, [int status = 200]) => http.Response.bytes(
    utf8.encode(jsonEncode(body)),
    status,
    headers: {'content-type': 'application/json'},
  );

  http.Response _handle(http.Request req) {
    // Persian (fa) catalogue text was not recorded; the Pashto recording stands in.
    final lang = switch (req.headers['Accept-Language']) {
      'en' => 'en',
      _ => 'ps',
    };
    final signedIn = req.headers['Authorization'] == 'Bearer test-token';
    final path = req.url.path.replaceFirst('/api/v1', '');
    final route = '${req.method} $path';
    Map<String, dynamic> cart() {
      final c = fixture('en', cartHasItems ? 'cart' : 'cart-empty');
      return editCart == null || !cartHasItems
          ? c
          : {'data': editCart!(c['data'] as Map<String, dynamic>)};
    }

    switch (route) {
      case 'GET /categories':
        return _json(fixture(lang, 'categories'));
      case 'GET /products':
        return _json(fixture(lang, 'products'));
      case 'POST /cart':
        return _json({
          'cart_token': 'guest-cart-token',
          ...fixture('en', 'cart-empty'),
        }, 201);
      case 'GET /cart':
        if (!signedIn && req.headers['X-Cart-Token'] == null) {
          return _json(fixture('en', 'problem'), 400);
        }
        return _json(cart());
      case 'DELETE /cart/items':
        cartHasItems = false;
        return _json(cart());
      case 'POST /cart/merge':
        cartHasItems = true;
        return _json(cart());
      case 'POST /auth/otp/request':
        return _json(fixture('en', 'otp-requested'));
      case 'POST /auth/otp/verify':
        final body = jsonDecode(req.body) as Map<String, dynamic>;
        if (body['code'] != correctCode) {
          return _json(fixture('en', 'problem'), 422);
        }
        return _json({
          'data': {
            'token': 'test-token',
            'token_type': 'Bearer',
            'expires_at': '2027-01-01T00:00:00Z',
            'is_new_user': false,
            'user': {
              'uuid': '01a23a46-0000-7000-8000-000000000001',
              'phone': body['phone'],
            },
          },
        });
      case 'POST /auth/logout':
        return http.Response('', 204);
      case 'GET /me/wishlist':
        return signedIn
            ? _json(fixture('en', 'wishlist'))
            : _json({'code': 'UNAUTHENTICATED', 'status': 401}, 401);
    }
    if (route == 'GET /stars/rewards') {
      return _json(fixture(lang, 'star-rewards'));
    }
    if (route == 'GET /auctions') {
      final page = fixture('en', 'auctions');
      if (!signedIn) {
        for (final a in page['data'] as List) {
          (a as Map<String, dynamic>).remove('viewer');
        }
      }
      return _json(page);
    }
    if (req.method == 'GET' &&
        RegExp(r'^/auctions/[^/]+/bids$').hasMatch(path)) {
      return _json(fixture('en', 'auction-bids'));
    }
    if (req.method == 'GET' && RegExp(r'^/auctions/[^/]+$').hasMatch(path)) {
      return _json({'data': _auction(signedIn: signedIn)});
    }
    if (req.method == 'GET' && path.startsWith('/sellers/')) {
      return _json(fixture('en', 'seller'));
    }
    if (req.method == 'POST' &&
        RegExp(r'^/auctions/[^/]+/bids$').hasMatch(path)) {
      if (!signedIn) {
        return _json({'code': 'UNAUTHENTICATED', 'status': 401}, 401);
      }
      if (bidErrors.isNotEmpty) {
        final code = bidErrors.removeAt(0);
        return _json({'code': code, 'status': 409, 'title': code}, 409);
      }
      leading = true;
      return _json({
        'data': {
          ...fixture('en', 'bid-placed')['data'] as Map<String, dynamic>,
          'auction': _auction(signedIn: true),
        },
      }, 201);
    }
    if (req.method == 'GET' &&
        RegExp(r'^/products/[^/]+/contact$').hasMatch(path)) {
      return signedIn
          ? _json(fixture('en', 'product-contact'))
          : _json({'code': 'UNAUTHENTICATED', 'status': 401}, 401);
    }
    if (req.method == 'GET' && path.startsWith('/products/')) {
      return _json(fixture(lang, productFixture));
    }
    if (req.method == 'GET' &&
        RegExp(r'^/stores/[^/]+/products$').hasMatch(path)) {
      return _json(fixture(lang, 'store-products'));
    }
    if (req.method == 'GET' &&
        RegExp(r'^/stores/[^/]+/ratings$').hasMatch(path)) {
      return _json(fixture('en', 'store-ratings'));
    }
    if (req.method == 'POST' &&
        RegExp(r'^/ratings/[^/]+/report$').hasMatch(path)) {
      ratingReports.add(
        (jsonDecode(req.body) as Map<String, dynamic>)['reason'] as String,
      );
      return _json({
        'data': {'reported': true},
      }, 201);
    }
    if (req.method == 'GET' && path.startsWith('/stores/')) {
      return _json(fixture(lang, 'store'));
    }
    if (req.method == 'PUT' && path.startsWith('/cart/items/')) {
      cartHasItems = true;
      return _json(cart());
    }
    if (path.startsWith('/me/wishlist/')) return http.Response('', 204);
    if (route == 'GET /geo/provinces') return _json(fixture('en', 'provinces'));
    final account =
        path.startsWith('/me/') ||
        path.startsWith('/checkout') ||
        path.startsWith('/orders');
    if (account && !signedIn) {
      return _json({'code': 'UNAUTHENTICATED', 'status': 401}, 401);
    }
    if (path.startsWith('/me/watchlist/auctions/')) {
      watching = req.method == 'PUT';
      return http.Response('', 204);
    }
    if (route == 'GET /me/auction-bids') {
      return _json(fixture('en', 'my-auction-bids'));
    }
    if (route == 'GET /me/watchlist/auctions') {
      return _json(fixture('en', 'auction-watchlist'));
    }
    if (route == 'GET /me/auction-transactions') {
      return _json(_transactions(req.url.queryParameters['role'] ?? 'buyer'));
    }
    final tx = RegExp(
      r'^/me/auction-transactions/[^/]+/(handed-over|confirm-received|no-show|dispute)$',
    ).firstMatch(path);
    if (req.method == 'POST' && tx != null) {
      txActions.add(tx[1]!);
      final role = tx[1] == 'handed-over' || tx[1] == 'no-show'
          ? 'seller'
          : 'buyer';
      return _json({'data': (_transactions(role)['data'] as List).first});
    }
    if (route == 'POST /ratings' ||
        (req.method == 'PATCH' && path.startsWith('/ratings/'))) {
      final b = jsonDecode(req.body) as Map<String, dynamic>;
      if (ratingErrors.isNotEmpty) {
        final code = ratingErrors.removeAt(0);
        return _json({'code': code, 'status': 422, 'title': code}, 422);
      }
      final r = fixture('en', 'rating');
      (r['data'] as Map<String, dynamic>)['overall'] = b['overall'];
      if (req.method == 'PATCH') {
        ratingEdits.add(b);
        return _json(r);
      }
      ratingBodies.add(b);
      rated.add('${b['vendor_order']}/${b['subject']}');
      return _json(r, 201);
    }
    switch (route) {
      case 'GET /me/rating-opportunities':
        final o = fixture('en', 'rating-opportunities');
        o['data'] = [
          for (final x in o['data'] as List)
            if (!rated.contains(
              '${((x as Map<String, dynamic>)['vendor_order'] as Map)['uuid']}/${x['subject']}',
            ))
              x,
        ];
        return _json(o);
      case 'GET /me/ratings':
        return _json(fixture('en', 'my-ratings'));
      case 'GET /me/stars':
        final w = fixture('en', 'stars-wallet');
        if (redeemed) {
          final d = w['data'] as Map<String, dynamic>;
          final cost =
              (fixture('en', 'star-redemption')['data']
                      as Map<String, dynamic>)['stars']
                  as int;
          d
            ..['available'] = (d['available'] as int) - cost
            ..['total_redeemed'] = (d['total_redeemed'] as int) + cost;
        }
        return _json(w);
      case 'GET /me/stars/transactions':
        final page = fixture('en', 'star-transactions');
        if (req.url.queryParameters['cursor'] == null) {
          (page['meta'] as Map<String, dynamic>)['next_cursor'] =
              '01a25587-0000-7000-8000-00000000c0de';
        } else {
          page['data'] = (page['data'] as List).take(1).toList();
        }
        return _json(page);
      case 'POST /me/stars/redemptions':
        redeemKeys.add(req.headers['Idempotency-Key'] ?? '');
        if (redeemErrors.isNotEmpty) {
          final code = redeemErrors.removeAt(0);
          return _json({'code': code, 'status': 409, 'title': code}, 409);
        }
        redeemed = true;
        return _json(fixture('en', 'star-redemption'), 201);
      case 'GET /me/coupons':
        return _json(
          _coupons(usable: req.url.queryParameters['status'] == 'usable'),
        );
      case 'GET /me/addresses':
        return _json({'data': addresses});
      case 'POST /me/addresses':
        final b = jsonDecode(req.body) as Map<String, dynamic>;
        final a = {
          'uuid':
              '01a24657-0000-7000-8000-${addresses.length.toString().padLeft(12, '0')}',
          'label': b['label'],
          'recipient_name': b['recipient_name'],
          'recipient_phone': '+93700000000',
          'province': {'code': b['province_code'], 'name': 'Kabul'},
          'landmark': b['landmark'],
          'address_line': b['address_line'],
          'location': b['location'],
          'is_default': false,
          'created_at': null,
          'updated_at': null,
        };
        addresses.add(a);
        return _json({'data': a}, 201);
      case 'POST /checkout/quote':
        return _json(_quote(jsonDecode(req.body) as Map<String, dynamic>));
      case 'POST /orders':
        if (placeError != null) {
          final code = placeError;
          placeError = null;
          return _json({'code': code, 'status': 409, 'title': code}, 409);
        }
        cartHasItems = false;
        return _json({'data': _order()}, 201);
      case 'GET /orders':
        return _json(fixture('en', 'orders'));
    }
    if (req.method == 'GET' &&
        RegExp(r'^/orders/[^/]+/vendor-orders/[^/]+/delivery$')
            .hasMatch(path)) {
      return _json(fixture('en', 'tracking'));
    }
    if (req.method == 'GET' && path.startsWith('/orders/')) {
      return _json({'data': _order()});
    }
    final action = RegExp(
      r'^/orders/[^/]+/vendor-orders/([^/]+)/(cancel|return)$',
    ).firstMatch(path);
    if (req.method == 'POST' && action != null) {
      (action[2] == 'cancel' ? cancelled : returnRequested).add(action[1]!);
      return _json({'data': _order()});
    }
    return _json({'code': 'NOT_FOUND', 'status': 404}, 404);
  }
}

/// TEST ONLY: in-memory replacement for the platform keystore.
class MemorySessionStorage implements SessionStorage {
  final values = <String, String>{};

  @override
  Future<String?> read(String key) async => values[key];

  @override
  Future<void> write(String key, String? value) async =>
      value == null ? values.remove(key) : values[key] = value;
}
