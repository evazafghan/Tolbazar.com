import 'dart:convert';

import 'package:http/http.dart' as http;

import 'auction_models.dart';
import 'rating_models.dart';
import 'stars_models.dart';
import 'models.dart';

/// An RFC 9457 problem from the API, with its stable `code` (e.g. OTP_INVALID).
class ApiException implements Exception {
  const ApiException(this.status, this.code, [this.title]);
  final int status;
  final String code;
  final String? title;

  /// No response at all (offline, DNS, timeout).
  static const network = ApiException(0, 'NETWORK');

  @override
  String toString() => 'ApiException($status, $code)';
}

/// Typed client for /api/v1. The token and guest cart token are attached when present.
class ApiClient {
  ApiClient({
    required this.baseUrl,
    required this.locale,
    this.token,
    this.cartToken,
    http.Client? client,
    this.timeout = const Duration(seconds: 20),
    this.stagingKey = const String.fromEnvironment('STAGING_KEY'),
  }) : _http = client ?? http.Client();

  final String baseUrl;
  final String locale;
  final String? token;
  final String? cartToken;
  final Duration timeout;

  /// Staging and the local trial server (LOCAL_SERVER.md) only: the edge proxy answers `api.<staging domain>` only
  /// with this shared header. Set at build time (--dart-define=STAGING_KEY=...); empty in production builds.
  final String stagingKey;
  final http.Client _http;

  ApiClient copyWith({
    String? locale,
    String? token,
    String? cartToken,
    bool clearToken = false,
    bool clearCartToken = false,
  }) => ApiClient(
    baseUrl: baseUrl,
    locale: locale ?? this.locale,
    token: clearToken ? null : token ?? this.token,
    cartToken: clearCartToken ? null : cartToken ?? this.cartToken,
    client: _http,
    timeout: timeout,
    stagingKey: stagingKey,
  );

  Future<Object?> _call(
    String method,
    String path, {
    Map<String, Object?>? query,
    Object? body,
    Map<String, String> headers = const {},
  }) async {
    final q = <String, String>{
      for (final e in (query ?? const <String, Object?>{}).entries)
        if (e.value != null && e.value != '')
          e.key: e.value is bool
              ? ((e.value as bool) ? '1' : '0')
              : '${e.value}',
    };
    final uri = Uri.parse('${baseUrl.replaceAll(RegExp(r'/$'), '')}$path')
        .replace(queryParameters: q.isEmpty ? null : q);
    final req = http.Request(method, uri)
      ..headers['Accept'] = 'application/json'
      ..headers['Accept-Language'] = locale;
    if (token != null) req.headers['Authorization'] = 'Bearer $token';
    if (stagingKey.isNotEmpty) req.headers['X-Staging-Key'] = stagingKey;
    if (cartToken != null) req.headers['X-Cart-Token'] = cartToken!;
    req.headers.addAll(headers);
    if (body != null) {
      req.headers['Content-Type'] = 'application/json';
      req.body = jsonEncode(body);
    }
    final http.Response res;
    try {
      res = await http.Response.fromStream(
        await _http.send(req).timeout(timeout),
      );
    } on Exception {
      throw ApiException.network;
    }
    if (res.statusCode == 204) return null;
    final Object? json = res.body.isEmpty
        ? null
        : jsonDecode(utf8.decode(res.bodyBytes));
    if (res.statusCode >= 400) {
      final p = json is Map ? json : const {};
      throw ApiException(
        res.statusCode,
        (p['code'] as String?) ?? 'HTTP_${res.statusCode}',
        p['title'] as String?,
      );
    }
    return json;
  }

  Future<Json> _data(
    String method,
    String path, {
    Map<String, Object?>? query,
    Object? body,
    Map<String, String> headers = const {},
  }) async =>
      (await _call(method, path, query: query, body: body, headers: headers))!
          as Json;

  String _seg(String s) => Uri.encodeComponent(s);

  // Browse (public)
  Future<List<Category>> categories() async => [
    for (final c in (await _data('GET', '/categories'))['data'] as List)
      Category.fromJson(c as Json),
  ];

  /// [sort]: relevance (default), price_asc, price_desc, newest.
  Future<ListingPage> products({
    String? q,
    String? category,
    String? sort,
    bool? inStock,
    int? page,
    int? perPage,
  }) async => ListingPage.fromJson(
    await _data(
      'GET',
      '/products',
      query: {
        'q': q,
        'category': category,
        'sort': sort,
        'in_stock': inStock,
        'page': page,
        'per_page': perPage,
      },
    ),
  );

  Future<ProductDetail> product(String uuid) async => ProductDetail.fromJson(
    (await _data('GET', '/products/${_seg(uuid)}'))['data'] as Json,
  );

  /// Store phone numbers for an enquiry-only product (signed in).
  Future<List<StoreContact>> productContact(String uuid) async {
    final d =
        (await _data('GET', '/products/${_seg(uuid)}/contact'))['data'] as Json;
    return [
      for (final s in d['stores'] as List) StoreContact.fromJson(s as Json),
    ];
  }

  Future<Store> store(String slug) async => Store.fromJson(
    (await _data('GET', '/stores/${_seg(slug)}'))['data'] as Json,
  );

  Future<ListingPage> storeProducts(
    String slug, {
    int? page,
    int? perPage,
  }) async => ListingPage.fromJson(
    await _data(
      'GET',
      '/stores/${_seg(slug)}/products',
      query: {'page': page, 'per_page': perPage},
    ),
  );

  // Cart: guest (cartToken) or account (token)
  Future<(String?, Cart)> createCart() async {
    final r = await _data('POST', '/cart');
    return (r['cart_token'] as String?, Cart.fromJson(r['data'] as Json));
  }

  Future<Cart> cart() async =>
      Cart.fromJson((await _data('GET', '/cart'))['data'] as Json);

  Future<Cart> setCartItem(String offerUuid, int qty) async => Cart.fromJson(
    (await _data(
          'PUT',
          '/cart/items/${_seg(offerUuid)}',
          body: {'qty': qty},
        ))['data']
        as Json,
  );

  Future<Cart> removeCartItem(String offerUuid) async => Cart.fromJson(
    (await _data('DELETE', '/cart/items/${_seg(offerUuid)}'))['data'] as Json,
  );

  Future<Cart> clearCart() async =>
      Cart.fromJson((await _data('DELETE', '/cart/items'))['data'] as Json);

  Future<Cart> mergeCart(String guestCartToken) async => Cart.fromJson(
    (await _data(
          'POST',
          '/cart/merge',
          body: {'cart_token': guestCartToken},
        ))['data']
        as Json,
  );

  // Wishlist (signed in)
  Future<List<WishlistItem>> wishlist() async => [
    for (final w in (await _data('GET', '/me/wishlist'))['data'] as List)
      WishlistItem.fromJson(w as Json),
  ];

  Future<void> saveToWishlist(String offerUuid) =>
      _call('PUT', '/me/wishlist/${_seg(offerUuid)}');

  Future<void> removeFromWishlist(String offerUuid) =>
      _call('DELETE', '/me/wishlist/${_seg(offerUuid)}');

  // Auth
  Future<OtpRequested> requestOtp(String phone) async => OtpRequested.fromJson(
    (await _data('POST', '/auth/otp/request', body: {'phone': phone}))['data']
        as Json,
  );

  Future<AuthSession> verifyOtp(
    String phone,
    String code, {
    required String platform,
    String? deviceName,
  }) async => AuthSession.fromJson(
    (await _data(
          'POST',
          '/auth/otp/verify',
          body: {
            'phone': phone,
            'code': code,
            'device': {
              'app': 'customer',
              'platform': platform,
              'name': ?deviceName,
            },
          },
        ))['data']
        as Json,
  );

  Future<void> logout() => _call('POST', '/auth/logout');

  // Addresses (signed in)
  Future<List<Province>> provinces() async => [
    for (final p in (await _data('GET', '/geo/provinces'))['data'] as List)
      Province.fromJson(p as Json),
  ];

  Future<List<Address>> addresses() async => [
    for (final a in (await _data('GET', '/me/addresses'))['data'] as List)
      Address.fromJson(a as Json),
  ];

  Future<Address> createAddress(NewAddress a) async => Address.fromJson(
    (await _data('POST', '/me/addresses', body: a.toJson()))['data'] as Json,
  );

  // Checkout and orders (signed in)

  /// Prices the account cart. [fulfillment] maps store uuid → chosen method.
  Future<Quote> quote({
    String? addressUuid,
    Map<String, FulfillmentMethod> fulfillment = const {},
    String? coupon,
  }) async => Quote.fromJson(
    (await _data(
          'POST',
          '/checkout/quote',
          body: {
            'address_id': addressUuid,
            'coupon': ?coupon,
            if (fulfillment.isNotEmpty)
              'fulfillment': [
                for (final e in fulfillment.entries)
                  {'store': e.key, 'method': e.value},
              ],
          },
        ))['data']
        as Json,
  );

  /// Places the quoted order (cash on delivery). The same [idempotencyKey] for a retry
  /// returns the order already placed instead of a second one.
  Future<Order> placeOrder(
    String quoteId, {
    required String idempotencyKey,
    String? note,
  }) async => Order.fromJson(
    (await _data(
          'POST',
          '/orders',
          body: {'quote_id': quoteId, 'payment_method': 'cod', 'note': note},
          headers: {'Idempotency-Key': idempotencyKey},
        ))['data']
        as Json,
  );

  Future<OrderListPage> orders({String? cursor}) async =>
      OrderListPage.fromJson(
        await _data('GET', '/orders', query: {'cursor': cursor}),
      );

  Future<Order> order(String uuid) async => Order.fromJson(
    (await _data('GET', '/orders/${_seg(uuid)}'))['data'] as Json,
  );

  /// Delivery status, courier and the delivery code (poll about every 15 s while live).
  Future<Tracking> tracking(
    String order,
    String vendorOrder,
  ) async => Tracking.fromJson(
    (await _data(
          'GET',
          '/orders/${_seg(order)}/vendor-orders/${_seg(vendorOrder)}/delivery',
        ))['data']
        as Json,
  );

  /// [reasonCode]: one of [cancelReasons].
  Future<void> cancelVendorOrder(
    String order,
    String vendorOrder,
    String reasonCode,
  ) => _call(
    'POST',
    '/orders/${_seg(order)}/vendor-orders/${_seg(vendorOrder)}/cancel',
    body: {'reason_code': reasonCode},
  );

  Future<void> requestReturn(String order, String vendorOrder, String reason) =>
      _call(
        'POST',
        '/orders/${_seg(order)}/vendor-orders/${_seg(vendorOrder)}/return',
        body: {'reason': reason},
      );

  // Auctions (public; a customer token adds `viewer`)

  /// [status]: live (default), scheduled or ended. [sort]: ending_soon (default),
  /// newest, price_asc, price_desc, most_bids.
  Future<AuctionPage> auctions({
    String? status,
    String? sort,
    String? q,
    String? seller,
    int? page,
  }) async => AuctionPage.fromJson(
    await _data(
      'GET',
      '/auctions',
      query: {
        'status': status,
        'sort': sort,
        'q': q,
        'seller': seller,
        'page': page,
      },
    ),
  );

  Future<Auction> auction(String uuid) async => Auction.fromJson(
    (await _data('GET', '/auctions/${_seg(uuid)}'))['data'] as Json,
  );

  /// Newest first; bidders are masked ("Bidder N").
  Future<List<AuctionBid>> auctionBids(String uuid) async => [
    for (final b
        in (await _data('GET', '/auctions/${_seg(uuid)}/bids'))['data'] as List)
      AuctionBid.fromJson(b as Json),
  ];

  Future<SellerPublic> seller(String uuid) async => SellerPublic.fromJson(
    (await _data('GET', '/sellers/${_seg(uuid)}'))['data'] as Json,
  );

  // Stars (loyalty points; signed in except the reward list)

  Future<List<StarReward>> starRewards() async => [
    for (final r in (await _data('GET', '/stars/rewards'))['data'] as List)
      StarReward.fromJson(r as Json),
  ];

  Future<StarsWallet> stars() async =>
      StarsWallet.fromJson((await _data('GET', '/me/stars'))['data'] as Json);

  Future<StarTransactionPage> starTransactions({String? cursor}) async =>
      StarTransactionPage.fromJson(
        await _data('GET', '/me/stars/transactions', query: {'cursor': cursor}),
      );

  /// Swaps Stars for [reward]'s coupon. The same [idempotencyKey] for a retry returns the
  /// redemption already made instead of spending the Stars twice.
  Future<StarRedemption> redeemReward(
    String reward, {
    required String idempotencyKey,
  }) async => StarRedemption.fromJson(
    (await _data(
          'POST',
          '/me/stars/redemptions',
          body: {'reward': reward},
          headers: {'Idempotency-Key': idempotencyKey},
        ))['data']
        as Json,
  );

  /// The customer's coupons; [usable] for issued ones that have not expired.
  Future<List<Coupon>> coupons({bool usable = false}) async => [
    for (final c
        in (await _data(
              'GET',
              '/me/coupons',
              query: {'status': usable ? 'usable' : 'all'},
            ))['data']
            as List)
      Coupon.fromJson(c as Json),
  ];

  // Ratings (feedback, not Stars; signed in except a store's public ratings)

  Future<List<RatingOpportunity>> ratingOpportunities() async => [
    for (final o
        in (await _data('GET', '/me/rating-opportunities'))['data'] as List)
      RatingOpportunity.fromJson(o as Json),
  ];

  Future<MyRatingPage> myRatings({String? cursor}) async =>
      MyRatingPage.fromJson(
        await _data('GET', '/me/ratings', query: {'cursor': cursor}),
      );

  /// Rates [subject] (store or driver) of [vendorOrder]: [overall] 1–5, optional topic
  /// [scores] and [comment].
  Future<MyRating> rate({
    required String vendorOrder,
    required RatingSubject subject,
    required int overall,
    Map<String, int> scores = const {},
    String? comment,
  }) async => MyRating.fromJson(
    (await _data(
          'POST',
          '/ratings',
          body: {
            'vendor_order': vendorOrder,
            'subject': subject,
            'overall': overall,
            'scores': scores,
            'comment': comment,
          },
        ))['data']
        as Json,
  );

  /// Changes the customer's own rating while it may still be edited.
  Future<MyRating> editRating(
    String rating, {
    required int overall,
    Map<String, int> scores = const {},
    String? comment,
  }) async => MyRating.fromJson(
    (await _data(
          'PATCH',
          '/ratings/${_seg(rating)}',
          body: {'overall': overall, 'scores': scores, 'comment': comment},
        ))['data']
        as Json,
  );

  /// Reports a published rating to TolBazar's moderators.
  Future<void> reportRating(String rating, String reason) => _data(
    'POST',
    '/ratings/${_seg(rating)}/report',
    body: {'reason': reason},
  );

  Future<StoreRatingPage> storeRatings(String slug, {String? cursor}) async =>
      StoreRatingPage.fromJson(
        await _data(
          'GET',
          '/stores/${_seg(slug)}/ratings',
          query: {'cursor': cursor},
        ),
      );

  // Auctions (signed in)

  /// Bids [amount] (minor units). The same [idempotencyKey] for a retry returns the bid
  /// already placed instead of a second one. Returns the auction after the bid.
  Future<Auction> placeBid(
    String auction,
    int amount, {
    required String idempotencyKey,
  }) async => Auction.fromJson(
    ((await _data(
              'POST',
              '/auctions/${_seg(auction)}/bids',
              body: {'amount': amount},
              headers: {'Idempotency-Key': idempotencyKey},
            ))['data']
            as Json)['auction']
        as Json,
  );

  /// Auctions the customer bid on, with their highest bid.
  Future<List<Auction>> myAuctionBids() async => [
    for (final a in (await _data('GET', '/me/auction-bids'))['data'] as List)
      Auction.fromJson(a as Json),
  ];

  Future<List<Auction>> auctionWatchlist() async => [
    for (final a
        in (await _data('GET', '/me/watchlist/auctions'))['data'] as List)
      Auction.fromJson(a as Json),
  ];

  Future<void> watchAuction(String uuid) =>
      _call('PUT', '/me/watchlist/auctions/${_seg(uuid)}');

  Future<void> unwatchAuction(String uuid) =>
      _call('DELETE', '/me/watchlist/auctions/${_seg(uuid)}');

  /// Won (role buyer) or sold (role seller) auctions.
  Future<List<AuctionTransaction>> auctionTransactions({String? role}) async =>
      [
        for (final t
            in (await _data(
                  'GET',
                  '/me/auction-transactions',
                  query: {'role': role},
                ))['data']
                as List)
          AuctionTransaction.fromJson(t as Json),
      ];

  Future<AuctionTransaction> _txAction(
    String uuid,
    String action, [
    Object? body,
  ]) async => AuctionTransaction.fromJson(
    (await _data(
          'POST',
          '/me/auction-transactions/${_seg(uuid)}/$action',
          body: body,
        ))['data']
        as Json,
  );

  /// Seller: the item was handed over ([method]: pickup or seller_delivery).
  Future<AuctionTransaction> markHandedOver(String uuid, String method) =>
      _txAction(uuid, 'handed-over', {'method': method});

  /// Buyer: received the item (completes the sale).
  Future<AuctionTransaction> confirmReceived(String uuid) =>
      _txAction(uuid, 'confirm-received');

  /// Seller: the buyer never came (after the payment deadline).
  Future<AuctionTransaction> reportNoShow(String uuid) =>
      _txAction(uuid, 'no-show');

  /// Buyer: report a problem. [reason]: one of [disputeReasons].
  Future<AuctionTransaction> openDispute(
    String uuid,
    String reason,
    String description,
  ) => _txAction(uuid, 'dispute', {
    'reason': reason,
    'description': description,
  });
}

/// Reasons a customer may give when cancelling (same list as the API and website).
const cancelReasons = [
  'changed_mind',
  'ordered_by_mistake',
  'found_cheaper',
  'delivery_too_slow',
  'other',
];
