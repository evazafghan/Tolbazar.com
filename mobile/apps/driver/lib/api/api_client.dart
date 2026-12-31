import 'dart:convert';

import 'package:http/http.dart' as http;

import 'models.dart';

/// An RFC 9457 problem from the API, with its stable `code` (e.g. OFFER_TAKEN).
class ApiException implements Exception {
  const ApiException(this.status, this.code, [this.extra = const {}]);
  final int status;
  final String code;
  final Json extra;

  /// No response at all (offline, DNS, timeout).
  static const network = ApiException(0, 'NETWORK');

  @override
  String toString() => 'ApiException($status, $code)';
}

/// Typed client for the Driver app endpoints of /api/v1 (token ability driver:*).
class ApiClient {
  ApiClient({
    required this.baseUrl,
    required this.locale,
    this.token,
    http.Client? client,
    this.timeout = const Duration(seconds: 20),
    this.stagingKey = const String.fromEnvironment('STAGING_KEY'),
  }) : _http = client ?? http.Client();

  final String baseUrl;
  final String locale;
  final String? token;
  final Duration timeout;

  /// Staging and the local trial server (LOCAL_SERVER.md) only: the edge proxy answers `api.<staging domain>` only
  /// with this shared header. Set at build time (--dart-define=STAGING_KEY=...); empty in production builds.
  final String stagingKey;
  final http.Client _http;

  ApiClient copyWith({String? locale, String? token, bool clearToken = false}) => ApiClient(
    baseUrl: baseUrl,
    locale: locale ?? this.locale,
    token: clearToken ? null : token ?? this.token,
    client: _http,
    timeout: timeout,
    stagingKey: stagingKey,
  );

  Future<Object?> _call(String method, String path, {Object? body}) async {
    final uri = Uri.parse('${baseUrl.replaceAll(RegExp(r'/$'), '')}$path');
    final req = http.Request(method, uri)
      ..headers['Accept'] = 'application/json'
      ..headers['Accept-Language'] = locale;
    if (token != null) req.headers['Authorization'] = 'Bearer $token';
    if (stagingKey.isNotEmpty) req.headers['X-Staging-Key'] = stagingKey;
    if (body != null) {
      req.headers['Content-Type'] = 'application/json';
      req.body = jsonEncode(body);
    }
    final http.Response res;
    try {
      res = await http.Response.fromStream(await _http.send(req).timeout(timeout));
    } on Exception {
      throw ApiException.network;
    }
    if (res.statusCode == 204) return null;
    final Object? json = res.body.isEmpty ? null : jsonDecode(utf8.decode(res.bodyBytes));
    if (res.statusCode >= 400) {
      final p = json is Map<String, dynamic> ? json : const <String, dynamic>{};
      throw ApiException(res.statusCode, (p['code'] as String?) ?? 'HTTP_${res.statusCode}', p);
    }
    return json;
  }

  Future<Json> _data(String method, String path, {Object? body}) async =>
      (await _call(method, path, body: body))! as Json;

  String _seg(String s) => Uri.encodeComponent(s);

  // Sign-in (app: driver)
  Future<OtpRequested> requestOtp(String phone) async =>
      OtpRequested.fromJson((await _data('POST', '/auth/otp/request', body: {'phone': phone}))['data'] as Json);

  Future<AuthSession> verifyOtp(String phone, String code, {required String platform}) async => AuthSession.fromJson(
    (await _data(
          'POST',
          '/auth/otp/verify',
          body: {
            'phone': phone,
            'code': code,
            'device': {'app': 'driver', 'platform': platform, 'name': 'TolBazar Driver'},
          },
        ))['data']
        as Json,
  );

  Future<void> logout() => _call('POST', '/auth/logout');

  // Driver app
  Future<DriverMe> me() async => DriverMe.fromJson((await _data('GET', '/driver/me'))['data'] as Json);

  Future<bool> setOnline(bool online) async =>
      ((await _data('POST', '/driver/availability', body: {'online': online}))['data'] as Json)['availability'] ==
      'online';

  Future<void> sendLocations(List<({LatLng at, DateTime time, int? accuracy})> points) => _call(
    'POST',
    '/driver/locations',
    body: {
      'points': [
        for (final p in points)
          {
            'lat': p.at.lat,
            'lng': p.at.lng,
            'accuracy_m': ?p.accuracy,
            'recorded_at': p.time.toUtc().toIso8601String(),
          },
      ],
    },
  );

  Future<List<Offer>> offers() async => [
    for (final o in (await _data('GET', '/driver/offers'))['data'] as List) Offer.fromJson(o as Json),
  ];

  Future<Job> acceptOffer(String uuid) async =>
      Job.fromJson((await _data('POST', '/driver/offers/${_seg(uuid)}/accept'))['data'] as Json);

  Future<void> rejectOffer(String uuid) => _call('POST', '/driver/offers/${_seg(uuid)}/reject');

  Future<List<Job>> jobs() async => [
    for (final j in (await _data('GET', '/driver/jobs'))['data'] as List) Job.fromJson(j as Json),
  ];

  Future<Job> job(String uuid) async =>
      Job.fromJson((await _data('GET', '/driver/jobs/${_seg(uuid)}'))['data'] as Json);

  /// [step]: arrived-pickup, picked-up, arrived-dropoff, release.
  Future<Job> step(String uuid, String step) async =>
      Job.fromJson((await _data('POST', '/driver/jobs/${_seg(uuid)}/$step'))['data'] as Json);

  Future<Job> deliver(String uuid, String code) async =>
      Job.fromJson((await _data('POST', '/driver/jobs/${_seg(uuid)}/deliver', body: {'code': code}))['data'] as Json);

  Future<Job> fail(String uuid, String reasonCode, String? note) async => Job.fromJson(
    (await _data(
          'POST',
          '/driver/jobs/${_seg(uuid)}/fail',
          body: {'reason_code': reasonCode, if (note != null && note.isNotEmpty) 'note': note},
        ))['data']
        as Json,
  );

  Future<Earnings> earnings() async => Earnings.fromJson(await _data('GET', '/driver/earnings'));
}
