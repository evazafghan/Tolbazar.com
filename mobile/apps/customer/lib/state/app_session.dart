import 'package:flutter/widgets.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import 'device_location.dart';
import 'session_storage.dart';

/// App-wide state: language, sign-in, guest cart and the cart badge.
class AppSession extends ChangeNotifier {
  AppSession({
    required this._api,
    required this._storage,
    required this.platform,
    this.location = const GeolocatorLocation(),
  });

  static const supportedLocales = [Locale('ps'), Locale('fa'), Locale('en')];
  static const _kLocale = 'locale',
      _kToken = 'token',
      _kCart = 'cart_token',
      _kPhone = 'phone';

  final SessionStorage _storage;

  /// `android` or `ios`, sent with the sign-in so the account's device list is meaningful.
  final String platform;

  /// Where the device is, for new delivery addresses (replaced in tests).
  final DeviceLocation location;
  ApiClient _api;
  Locale _locale = const Locale('ps');
  String? _phone;
  Cart? _cart;

  ApiClient get api => _api;
  Locale get locale => _locale;
  bool get signedIn => _api.token != null;
  String? get phone => _phone;
  Cart? get cart => _cart;
  int get cartCount => _cart?.itemCount ?? 0;

  /// Restores the saved session. Language: saved choice, else the device language if
  /// supported, else Pashto.
  Future<void> load(Locale? deviceLocale) async {
    final saved = await _storage.read(_kLocale);
    final device = deviceLocale?.languageCode;
    final code =
        saved ??
        (supportedLocales.any((l) => l.languageCode == device)
            ? device!
            : 'ps');
    _locale = Locale(code);
    _api = _api.copyWith(
      locale: code,
      token: await _storage.read(_kToken),
      cartToken: await _storage.read(_kCart),
    );
    _phone = await _storage.read(_kPhone);
    notifyListeners();
    await refreshCart();
  }

  Future<void> setLocale(Locale locale) async {
    _locale = locale;
    _api = _api.copyWith(locale: locale.languageCode);
    await _storage.write(_kLocale, locale.languageCode);
    notifyListeners();
    await refreshCart(); // names and amounts are localized by the API
  }

  /// Loads the cart if there is one. A guest cart that expired on the server is forgotten.
  Future<Cart?> refreshCart() async {
    if (_api.token == null && _api.cartToken == null) {
      _setCart(null);
      return null;
    }
    try {
      _setCart(await _api.cart());
    } on ApiException catch (e) {
      if (e.code == 'CART_NOT_FOUND' && _api.token == null) {
        await _setCartToken(null);
        _setCart(null);
      } else {
        rethrow;
      }
    }
    return _cart;
  }

  /// Adds [qty] to the line (the API sets absolute quantities). Creates a guest cart first
  /// when signed out and none exists.
  Future<Cart> addToCart(String offerUuid, int qty) async {
    if (_api.token == null && _api.cartToken == null) {
      final (token, _) = await _api.createCart();
      if (token == null) throw const ApiException(502, 'UPSTREAM_UNAVAILABLE');
      await _setCartToken(token);
    }
    final current = (await refreshCart())?.qtyOf(offerUuid) ?? 0;
    return _setCart(
      await _api.setCartItem(offerUuid, (current + qty).clamp(1, 999)),
    );
  }

  Future<Cart> setQty(String offerUuid, int qty) async =>
      _setCart(await _api.setCartItem(offerUuid, qty));

  Future<Cart> remove(String offerUuid) async =>
      _setCart(await _api.removeCartItem(offerUuid));

  Future<Cart> clearCart() async => _setCart(await _api.clearCart());

  Future<OtpRequested> requestCode(String phone) => _api.requestOtp(phone);

  /// Verifies the code, keeps the token and moves the guest cart into the account.
  Future<void> signIn(String phone, String code) async {
    final s = await _api.verifyOtp(phone, code, platform: platform);
    final guestCart = _api.cartToken;
    _api = _api.copyWith(token: s.token, clearCartToken: true);
    _phone = s.phone;
    await _storage.write(_kToken, s.token);
    await _storage.write(_kPhone, s.phone);
    if (guestCart != null) {
      try {
        _setCart(await _api.mergeCart(guestCart));
      } on ApiException catch (e) {
        if (e.code != 'CART_NOT_FOUND') rethrow;
      }
    }
    await _setCartToken(null);
    await refreshCart();
  }

  /// Signs out on the server when reachable; always forgets the token locally.
  Future<void> signOut() async {
    try {
      await _api.logout();
    } on ApiException {
      // Offline or token already revoked: forgetting it locally is what matters.
    }
    _api = _api.copyWith(clearToken: true);
    _phone = null;
    await _storage.write(_kToken, null);
    await _storage.write(_kPhone, null);
    _setCart(null);
  }

  Future<void> _setCartToken(String? token) async {
    _api = token == null
        ? _api.copyWith(clearCartToken: true)
        : _api.copyWith(cartToken: token);
    await _storage.write(_kCart, token);
  }

  Cart _setCart(Cart? cart) {
    _cart = cart;
    notifyListeners();
    return cart ??
        const Cart(
          groups: [],
          itemCount: 0,
          subtotal: Money(amount: 0, currency: 'AFN', formatted: ''),
          hasIssues: false,
        );
  }
}
