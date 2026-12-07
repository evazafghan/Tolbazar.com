// TEST ONLY. A fake /api/v1 for the Driver app endpoints. The JSON shapes follow the API
// (Delivery\Services\JobPresenter, DriverAppController; API_DOCUMENTATION.md §3.5).
import 'dart:convert';

import 'package:http/http.dart' as http;
import 'package:http/testing.dart';

const correctOtp = '123456';
const correctDeliveryCode = '482913';
const offerUuid = '019a0000-0000-7000-8000-00000000a001';
const jobUuid = '019a0000-0000-7000-8000-00000000b001';

Map<String, dynamic> money(int amount) => {'amount': amount, 'currency': 'AFN', 'formatted': '${amount ~/ 100} AFN'};

enum Who { platform, vendor, customer }

class FakeBackend {
  FakeBackend({this.who = Who.platform});

  Who who;
  String driverStatus = 'approved';
  bool online = false;
  bool hasOffer = true;

  /// The next accept answers with this problem code (409) instead of the job.
  String? acceptError;

  /// Null until accepted (or pre-set for a vendor driver's assignment).
  String? jobStatus;
  int codeAttemptsLeft = 5;
  final requests = <http.Request>[];

  late final client = MockClient((req) async {
    requests.add(req);
    return _handle(req);
  });

  Iterable<String> get calls => requests.map((r) => '${r.method} ${r.url.path.replaceFirst('/api/v1', '')}');

  Map<String, dynamic> bodyOf(String call) =>
      jsonDecode(requests.lastWhere((r) => '${r.method} ${r.url.path.replaceFirst('/api/v1', '')}' == call).body)
          as Map<String, dynamic>;

  http.Response _json(Object body, [int status = 200]) =>
      http.Response.bytes(utf8.encode(jsonEncode(body)), status, headers: {'content-type': 'application/json'});

  http.Response _problem(int status, String code, [Map<String, dynamic> extra = const {}]) =>
      _json({'type': 'about:blank', 'title': code, 'status': status, 'code': code, ...extra}, status);

  Map<String, dynamic> get _store => {
    'uuid': '019a0000-0000-7000-8000-00000000c001',
    'name': 'Kabul Fresh',
    'province': {'code': 'KBL', 'name': 'Kabul'},
  };

  Map<String, dynamic> _job() {
    final live = jobStatus == 'assigned' || jobStatus == 'picked_up';
    return {
      'uuid': jobUuid,
      'mode': who == Who.vendor ? 'vendor' : 'platform',
      'status': jobStatus,
      'vendor_order': {'uuid': '019a0000-0000-7000-8000-00000000d001', 'number': 'TB-1042-1', 'status': 'ready'},
      'store': {
        ..._store,
        'address': 'Shahr-e Naw, Street 3',
        'phone': '+93700000001',
        'location': {'lat': 34.5300, 'lng': 69.1700},
      },
      'dropoff': {
        'province': {'code': 'KBL', 'name': 'Kabul'},
        'recipient_name': live ? 'Ahmad' : null,
        'recipient_phone': live ? '+93700000002' : null,
        'landmark': live ? 'Near the blue mosque' : null,
        'address_line': live ? 'Karte Se, House 12' : null,
        'location': live ? {'lat': 34.5100, 'lng': 69.1400} : null,
      },
      'distance_m': 4200,
      'cash_to_collect': money(150000),
      'fee': money(10000),
      'earning': who == Who.platform ? money(8500) : null,
      'wave': who == Who.platform ? 1 : null,
      'escalated': false,
      'courier': null,
      'code_attempts_left': jobStatus == 'picked_up' ? codeAttemptsLeft : null,
    };
  }

  Map<String, dynamic> _offer() => {
    'uuid': offerUuid,
    'expires_at': DateTime.now().toUtc().add(const Duration(seconds: 30)).toIso8601String(),
    'wave': 1,
    'distance_to_pickup_m': 1200,
    'job': {
      'uuid': jobUuid,
      'distance_m': 4200,
      'store': _store,
      'dropoff': {
        'province': {'code': 'KBL', 'name': 'Kabul'},
      },
      'earning': money(8500),
      'cash_to_collect': money(150000),
    },
  };

  http.Response _handle(http.Request req) {
    final path = req.url.path.replaceFirst('/api/v1', '');
    final call = '${req.method} $path';
    final body = req.body.isEmpty ? const <String, dynamic>{} : jsonDecode(req.body) as Map<String, dynamic>;
    final platformOnly = who != Who.platform ? _problem(403, 'PLATFORM_DRIVER_ONLY') : null;

    switch (call) {
      case 'POST /auth/otp/request':
        return _json({
          'data': {'resend_after': 60, 'expires_in': 300},
        });
      case 'POST /auth/otp/verify':
        if (body['code'] != correctOtp) return _problem(422, 'OTP_INVALID');
        if (who == Who.customer) return _problem(403, 'DRIVER_NOT_APPROVED');
        return _json({
          'data': {
            'token': 'driver-token',
            'user': {'phone': body['phone']},
          },
        });
      case 'POST /auth/logout':
        return http.Response('', 204);
      case 'GET /driver/me':
        return _json({
          'data': {
            'platform': who == Who.platform
                ? {
                    'uuid': '019a0000-0000-7000-8000-00000000e001',
                    'status': driverStatus,
                    'availability': online ? 'online' : 'offline',
                    'vehicle_type': 'motorcycle',
                    'max_concurrent_jobs': 1,
                  }
                : null,
            'vendor': who == Who.vendor
                ? [
                    {
                      'uuid': '019a0000-0000-7000-8000-00000000f001',
                      'name': 'Karim',
                      'vehicle_type': 'motorcycle',
                      'business': {'uuid': '019a0000-0000-7000-8000-00000000f002', 'display_name': 'Kabul Fresh'},
                    },
                  ]
                : [],
          },
        });
      case 'POST /driver/availability':
        if (platformOnly != null) return platformOnly;
        online = body['online'] as bool;
        return _json({
          'data': {'availability': online ? 'online' : 'offline'},
        });
      case 'POST /driver/locations':
        return _json({
          'data': {'accepted': (body['points'] as List).length},
        }, 202);
      case 'GET /driver/offers':
        if (platformOnly != null) return platformOnly;
        return _json({
          'data': [if (hasOffer && jobStatus == null) _offer()],
        });
      case 'POST /driver/offers/$offerUuid/accept':
        if (acceptError != null) return _problem(409, acceptError!);
        hasOffer = false;
        jobStatus = 'assigned';
        return _json({'data': _job()});
      case 'POST /driver/offers/$offerUuid/reject':
        hasOffer = false;
        return http.Response('', 204);
      case 'GET /driver/jobs':
        return _json({
          'data': [if (jobStatus == 'assigned' || jobStatus == 'picked_up') _job()],
        });
      case 'GET /driver/jobs/$jobUuid':
        return _json({'data': _job()});
      case 'POST /driver/jobs/$jobUuid/arrived-pickup':
      case 'POST /driver/jobs/$jobUuid/arrived-dropoff':
        return _json({'data': _job()});
      case 'POST /driver/jobs/$jobUuid/picked-up':
        jobStatus = 'picked_up';
        return _json({'data': _job()});
      case 'POST /driver/jobs/$jobUuid/deliver':
        if (body['code'] != correctDeliveryCode) {
          codeAttemptsLeft--;
          return codeAttemptsLeft == 0
              ? _problem(429, 'DELIVERY_CODE_LOCKED')
              : _problem(422, 'DELIVERY_CODE_INVALID', {'attempts_left': codeAttemptsLeft});
        }
        jobStatus = 'delivered';
        return _json({'data': _job()});
      case 'POST /driver/jobs/$jobUuid/fail':
        jobStatus = 'failed';
        return _json({'data': _job()});
      case 'POST /driver/jobs/$jobUuid/release':
        jobStatus = 'offering';
        hasOffer = false;
        return _json({'data': _job()});
      case 'GET /driver/earnings':
        if (platformOnly != null) return platformOnly;
        return _json({
          'data': [
            {
              'job_uuid': jobUuid,
              'status': 'pending',
              'gross': money(10000),
              'commission': money(1500),
              'net': money(8500),
              'cash_collected': money(150000),
              'created_at': '2026-12-07T08:30:00Z',
            },
          ],
          'meta': {
            'totals': [
              {'status': 'pending', 'jobs': 1, 'net': money(8500), 'cash_collected': money(150000)},
            ],
          },
        });
    }
    return _problem(404, 'NOT_FOUND');
  }
}
