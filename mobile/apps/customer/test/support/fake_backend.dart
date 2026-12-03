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

  /// Replaces the recorded cart (e.g. to test a store's minimum order).
  Map<String, dynamic> Function(Map<String, dynamic> cart)? editCart;

  late final client = MockClient((req) async {
    requests.add(req);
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
    if (req.method == 'GET' && path.startsWith('/products/')) {
      return _json(fixture(lang, 'product'));
    }
    if (req.method == 'GET' &&
        RegExp(r'^/stores/[^/]+/products$').hasMatch(path)) {
      return _json(fixture(lang, 'store-products'));
    }
    if (req.method == 'GET' && path.startsWith('/stores/')) {
      return _json(fixture(lang, 'store'));
    }
    if (req.method == 'PUT' && path.startsWith('/cart/items/')) {
      cartHasItems = true;
      return _json(cart());
    }
    if (path.startsWith('/me/wishlist/')) return http.Response('', 204);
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
