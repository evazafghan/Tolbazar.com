import 'dart:convert';

import 'package:http/http.dart' as http;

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
  }) : _http = client ?? http.Client();

  final String baseUrl;
  final String locale;
  final String? token;
  final String? cartToken;
  final Duration timeout;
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
  );

  Future<Object?> _call(
    String method,
    String path, {
    Map<String, Object?>? query,
    Object? body,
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
    if (cartToken != null) req.headers['X-Cart-Token'] = cartToken!;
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
  }) async => (await _call(method, path, query: query, body: body))! as Json;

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
}
