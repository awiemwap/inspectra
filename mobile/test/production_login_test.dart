import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/checklist.dart';
import 'package:inspectra_mobile/l10n.dart';

const tenant = '01m9f4n8554yk8d1ese56a4p4x';
final token = 'inspectra_${List.filled(64, 'a').join()}';
final base = validatedBase(productionApiBase);
http.Response error(int status, String code) => http.Response(
  jsonEncode({
    'error': {'code': code, 'details': {}},
  }),
  status,
  headers: {'content-type': 'application/json'},
);

class TestVault implements Vault {
  String? stored;
  @override
  Future<String?> read() async => stored;
  @override
  Future<void> write(String value) async {
    stored = value;
  }

  @override
  Future<void> clear() async {
    stored = null;
  }
}

void main() {
  test('production base is exact deployed HTTPS endpoint', () {
    expect(productionApiBase, 'https://inspect.patroliqr.id/api/v1');
    final configured = Api.configured();
    expect(configured.base, base);
    configured.close();
    final proof = List.filled(64, 'c').join();
    expect(validQr('${base.origin}/asset-qr/$tenant/$proof', base), true);
    expect(
      validQr('http://127.0.0.1:8000/asset-qr/$tenant/$proof', base),
      false,
    );
  });
  test('probe uses anonymous GET without sending bearer or password', () async {
    final api = Api(
      base,
      client: MockClient((r) async {
        expect(r.method, 'GET');
        expect(r.url.toString(), 'https://inspect.patroliqr.id/api/v1/me');
        expect(r.headers.containsKey('authorization'), false);
        expect(r.body, isEmpty);
        return error(401, 'unauthenticated');
      }),
    )..token = token;
    await api.probe();
    expect(api.token, token);
    api.close();
  });
  test(
    'probe does not misreport HTML 401 or successful unprotected identity',
    () async {
      final html = Api(
        base,
        client: MockClient(
          (_) async => http.Response('<html>Sign in</html>', 401),
        ),
      );
      await expectLater(
        html.probe(),
        throwsA(
          isA<ApiError>().having((e) => e.code, 'code', 'invalid_response'),
        ),
      );
      html.close();
      final open = Api(
        base,
        client: MockClient((_) async => http.Response('{"data":{}}', 200)),
      );
      await expectLater(
        open.probe(),
        throwsA(
          isA<ApiError>().having((e) => e.code, 'code', 'unexpected_public_me'),
        ),
      );
      open.close();
    },
  );
  test(
    'disabled API and HTTPS rejection preserve machine error code',
    () async {
      final disabled = Api(
        base,
        client: MockClient((_) async => error(503, 'api_disabled')),
      );
      await expectLater(
        disabled.probe(),
        throwsA(isA<ApiError>().having((e) => e.code, 'code', 'api_disabled')),
      );
      disabled.close();
      final denied = Api(
        base,
        client: MockClient((_) async => error(403, 'https_required')),
      );
      await expectLater(
        denied.probe(),
        throwsA(
          isA<ApiError>().having((e) => e.code, 'code', 'https_required'),
        ),
      );
      denied.close();
    },
  );
  test(
    'login accepts no unverified token when me rejects; attempts token revoke',
    () async {
      final vault = TestVault();
      final paths = <String>[];
      final api = Api(
        base,
        client: MockClient((r) async {
          paths.add(r.url.path);
          if (r.url.path.endsWith('/auth/login'))
            return http.Response(
              jsonEncode({
                'data': {
                  'access_token': token,
                  'tenant': {'id': tenant},
                  'user': {'id': 5},
                },
              }),
              200,
            );
          expect(r.headers['authorization'], 'Bearer $token');
          if (r.url.path.endsWith('/me')) return error(401, 'unauthenticated');
          return http.Response('{"data":{"revoked":true}}', 200);
        }),
      );
      final session = Session(api, vault);
      await expectLater(
        session.login('uat@example.test', 'not-real', 'Test device'),
        throwsA(
          isA<ApiError>().having(
            (e) => e.code,
            'code',
            'session_verification_failed',
          ),
        ),
      );
      expect(paths, [
        '/api/v1/auth/login',
        '/api/v1/me',
        '/api/v1/auth/logout',
      ]);
      expect(session.profile, isNull);
      expect(api.token, isNull);
      expect(vault.stored, isNull);
      api.close();
    },
  );
  test(
    'tenant cannot login without api.external and no retries or token issued',
    () async {
      var calls = 0;
      final vault = TestVault();
      final api = Api(
        base,
        client: MockClient((_) async {
          calls++;
          return error(403, 'api_access_denied');
        }),
      );
      await expectLater(
        Session(
          api,
          vault,
        ).login('uat@example.test', 'not-real', 'Test device'),
        throwsA(
          isA<ApiError>().having((e) => e.code, 'code', 'api_access_denied'),
        ),
      );
      expect(calls, 1);
      expect(vault.stored, isNull);
      api.close();
    },
  );
  test(
    'diagnostics never show untrusted response codes or raw secret details',
    () {
      expect(
        diagnosticCode(
          const ApiError(403, 'api_access_denied', {'private': 'secret'}),
        ),
        '403 · api_access_denied',
      );
      expect(
        diagnosticCode(ApiError(500, 'unexpected $token')),
        '500 · request_failed',
      );
    },
  );
  test(
    'question progress reflects actual answered values, not inspection approval',
    () {
      expect(questionAnswered({'type': 'text'}, ' '), false);
      expect(questionAnswered({'type': 'number'}, 0), true);
      expect(questionAnswered({'type': 'multiple_select'}, []), false);
      expect(questionAnswered({'type': 'photo'}, {'sha256': 'abc'}), true);
      expect(questionAnswered({'type': 'photo'}, {}), false);
      expect(questionAnswered({'type': 'boolean'}, false), true);
    },
  );
}
