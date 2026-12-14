import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/checklist.dart';
import 'package:inspectra_mobile/field_tools.dart';
import 'dart:typed_data';

const tenant = '01m9f4n8554yk8d1ese56a4p4x';
const foreign = '01m9f4n8554yk8d1ese56a4p4y';
const question = '01m9f4n8554yk8d1ese56a4p4z';
final validToken = 'inspectra_${List.filled(64, 'a').join()}';
final legacy = 'inspectra:v1:${List.filled(64, 'b').join()}';
final proof = List.filled(64, 'c').join();
final base = validatedBase('https://inspectra.example.test/api/v1');
http.Response ok(dynamic data) => http.Response(
  jsonEncode({'data': data}),
  200,
  headers: {'content-type': 'application/json'},
);

class MemoryVault implements Vault {
  String? value;
  @override
  Future<String?> read() async => value;
  @override
  Future<void> write(String v) async {
    value = v;
  }

  @override
  Future<void> clear() async {
    value = null;
  }
}

Json me([String t = tenant]) => {
  'tenant': {'id': t, 'name': 'Example', 'role': 'inspector'},
  'user': {'id': 5, 'name': 'Example inspector'},
  'subscription': {},
};

void main() {
  test('HTTPS only unless explicitly configured private development host', () {
    expect(base.scheme, 'https');
    expect(
      () => validatedBase('http://10.0.2.2:8000/api/v1'),
      throwsA(isA<ApiError>()),
    );
    expect(
      validatedBase('http://10.0.2.2:8000/api/v1', allowDebugHttp: true).host,
      '10.0.2.2',
    );
    expect(
      () => validatedBase('http://example.test/api/v1', allowDebugHttp: true),
      throwsA(isA<ApiError>()),
    );
  });
  test(
    'API address rejects credentials query fragment and unexpected path',
    () {
      for (final url in [
        'https://a:b@example.test/api/v1',
        'https://example.test/api/v1?token=x',
        'https://example.test/api/v1#x',
        'https://example.test/wrong',
      ]) {
        expect(() => validatedBase(url), throwsA(isA<ApiError>()));
      }
    },
  );
  test('new and legacy QR accepted, external or modified URL denied', () {
    expect(validQr(legacy, base), true);
    expect(validQr('${base.origin}/asset-qr/$tenant/$proof', base), true);
    expect(
      validQr('https://evil.example/asset-qr/$tenant/$proof', base),
      false,
    );
    expect(validQr('${base.origin}/asset-qr/$tenant/$proof?x=1', base), false);
    expect(
      validQr('https://inspectra.example.test/other/$tenant/$proof', base),
      false,
    );
  });
  test('UUID v4 is unpredictable in test sample and correctly formatted', () {
    final ids = List.generate(100, (_) => operationId());
    expect(ids.toSet().length, 100);
    expect(
      ids.every(
        (v) => RegExp(
          r'^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$',
        ).hasMatch(v),
      ),
      true,
    );
  });
  test('protected data uses bound path and bearer header', () async {
    final api = Api(
      base,
      client: MockClient((r) async {
        expect(r.url, base.replace(path: '/api/v1/tenants/$tenant/tasks'));
        expect(r.headers['authorization'], 'Bearer $validToken');
        expect(r.followRedirects, false);
        return ok({'status': 'pending'});
      }),
    )..token = validToken;
    expect(
      (await api.data('GET', '/tenants/$tenant/tasks'))['status'],
      'pending',
    );
    api.close();
  });
  test(
    'redirects never followed and paths cannot escape configured origin',
    () async {
      var count = 0;
      final api = Api(
        base,
        client: MockClient((r) async {
          count++;
          return http.Response(
            '',
            302,
            headers: {'location': 'https://evil.example/'},
          );
        }),
      )..token = validToken;
      await expectLater(
        api.data('GET', '/me'),
        throwsA(
          isA<ApiError>().having((e) => e.code, 'code', 'redirect_blocked'),
        ),
      );
      await expectLater(
        api.data('GET', '//evil.example'),
        throwsA(isA<ApiError>()),
      );
      expect(count, 1);
      api.close();
    },
  );
  test(
    'network retry preserves operation id revision and exact body',
    () async {
      final bodies = <String>[];
      final api = Api(
        base,
        client: MockClient((r) async {
          bodies.add(r.body);
          if (bodies.length == 1) throw http.ClientException('test');
          return ok({'revision': proof});
        }),
      )..token = validToken;
      final mutation = Mutation(
        'PUT',
        '/tenants/$tenant/executions/$foreign/draft',
        {
          'revision': proof,
          'answers': {question: 'yes'},
        },
      );
      await expectLater(
        api.mutate(mutation),
        throwsA(isA<ApiError>().having((e) => e.uncertain, 'uncertain', true)),
      );
      expect((await api.mutate(mutation))['revision'], proof);
      expect(bodies[0], bodies[1]);
      api.close();
    },
  );
  test(
    'stale revision is a definitive rejection; login errors cannot expose secrets',
    () async {
      final api = Api(
        base,
        client: MockClient(
          (_) async => http.Response(
            jsonEncode({
              'error': {
                'code': 'stale_revision',
                'details': {'revision': proof},
              },
            }),
            409,
          ),
        ),
      )..token = validToken;
      await expectLater(
        api.data('GET', '/me'),
        throwsA(isA<ApiError>().having((e) => e.uncertain, 'uncertain', false)),
      );
      expect(
        const ApiError(422, 'validation_failed', {
          'password': 'private',
        }).toString().contains('private'),
        false,
      );
      api.close();
    },
  );
  test('401 clears only the token associated with the request', () async {
    var count = 0;
    final api = Api(
      base,
      client: MockClient(
        (_) async => http.Response('{"error":{"code":"unauthenticated"}}', 401),
      ),
    )..token = validToken;
    api.onUnauthorized = () async {
      api.token = null;
      count++;
    };
    await expectLater(api.data('GET', '/me'), throwsA(isA<ApiError>()));
    expect(api.token, isNull);
    expect(count, 1);
    api.close();
  });
  test(
    'login validates identity with me and stores only scoped secure record',
    () async {
      final vault = MemoryVault();
      final api = Api(
        base,
        client: MockClient((r) async {
          if (r.url.path.endsWith('/auth/login')) {
            expect(r.headers.containsKey('authorization'), false);
            return ok({...me(), 'access_token': validToken});
          }
          return ok(me());
        }),
      );
      final session = Session(api, vault);
      await session.login(
        'user@example.test',
        'private-password',
        'device',
        tenant: tenant,
      );
      expect(session.tenantPath, '/tenants/$tenant');
      expect(vault.value!.contains('private-password'), false);
      expect(jsonDecode(vault.value!)['user'], '5');
      api.close();
    },
  );
  test('restoration rejects mismatched tenant or server', () async {
    final vault = MemoryVault();
    final api = Api(base, client: MockClient((_) async => ok(me(foreign))));
    final session = Session(api, vault);
    await vault.write(
      jsonEncode({
        'base': base.toString(),
        'token': validToken,
        'tenant': tenant,
        'user': '5',
      }),
    );
    await expectLater(
      session.restore(),
      throwsA(
        isA<ApiError>().having((e) => e.code, 'code', 'session_mismatch'),
      ),
    );
    expect(vault.value, isNull);
    expect(api.token, isNull);
    await vault.write(
      jsonEncode({
        'base': 'https://other.example/api/v1',
        'token': validToken,
        'tenant': tenant,
        'user': '5',
      }),
    );
    await session.restore();
    expect(vault.value, isNull);
    api.close();
  });
  test('logout revokes before deleting local storage', () async {
    final vault = MemoryVault()..value = 'saved';
    final api = Api(
      base,
      client: MockClient((r) async {
        expect(r.url.path, '/api/v1/auth/logout');
        expect(vault.value, 'saved');
        return ok({'revoked': true});
      }),
    )..token = validToken;
    await Session(api, vault).logout();
    expect(vault.value, isNull);
    expect(api.token, isNull);
    api.close();
  });
  test('scalar draft excludes evidence and unknown keys', () {
    final scalar = scalarAnswers(
      [
        {'id': tenant, 'type': 'boolean'},
        {'id': foreign, 'type': 'photo'},
        {'id': question, 'type': 'signature'},
      ],
      {
        tenant: 'yes',
        foreign: {'sha256': proof},
        question: 'private',
        'unknown': 'invalid',
      },
    );
    expect(scalar, {tenant: 'yes'});
  });
  test('evidence prefix requires recognized image signature and max size', () {
    expect(() => imageData(Uint8List(16)), throwsA(isA<ApiError>()));
    expect(
      () => imageData(Uint8List(6 * 1024 * 1024)),
      throwsA(isA<ApiError>()),
    );
    final b = Uint8List.fromList([0xff, 0xd8, 0xff, ...List.filled(12, 0)]);
    expect(imageData(b), startsWith('data:image/jpeg;base64,'));
  });
}
