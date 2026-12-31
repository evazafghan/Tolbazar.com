import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:tolbazar_customer/api/api_client.dart';

/// The staging / local-server edge proxy answers the API only with X-Staging-Key (LOCAL_SERVER.md).
void main() {
  Future<Map<String, String>> headersSent(ApiClient Function(http.Client) make) async {
    late Map<String, String> sent;
    final client = MockClient((req) async {
      sent = req.headers;
      return http.Response('{"data":[]}', 200, headers: {'content-type': 'application/json'});
    });
    final api = make(client);
    await api.categories();
    return sent;
  }

  test('no staging key header by default (production builds)', () async {
    final h = await headersSent((c) => ApiClient(baseUrl: 'https://api.example', locale: 'ps', client: c));
    expect(h.containsKey('X-Staging-Key'), isFalse);
  });

  test('sends the staging key when the build sets one, also after copyWith', () async {
    final h = await headersSent((c) => ApiClient(baseUrl: 'https://api.example', locale: 'ps', client: c, stagingKey: 'k123')
        .copyWith(token: 't'));
    expect(h['X-Staging-Key'], 'k123');
    expect(h['Authorization'], 'Bearer t');
  });
}
