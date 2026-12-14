import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/server_settings.dart';
import 'package:inspectra_mobile/apar.dart';
import 'package:inspectra_mobile/theme.dart';

const tenant = '01m9f4n8554yk8d1ese56a4p4x';
const type = '01m9f4n8554yk8d1ese56a4p4y';
const otherType = '01m9f4n8554yk8d1ese56a4p4z';
const assetId = '01m9f4n8554yk8d1ese56a4p4w';
const taskId = '01m9f4n8554yk8d1ese56a4p4v';
final base = Uri.parse(productionApiBase);
final bearer = 'inspectra_${List.filled(64, 'a').join()}';

class Memory implements Vault {
  String? value;
  @override
  Future<String?> read() async => value;
  @override
  Future<void> write(String data) async {
    value = data;
  }

  @override
  Future<void> clear() async {
    value = null;
  }
}

Session member(Api api) => Session(api, Memory())
  ..profile = {
    'user': {'id': 1},
    'tenant': {'id': tenant, 'role': 'inspector'},
  };
http.Response ok(dynamic rows, {bool more = false}) => http.Response(
  jsonEncode({
    'data': rows,
    'meta': {'has_more': more},
  }),
  200,
);
Json asset({String assetType = type}) => {
  'id': assetId,
  'asset_type_id': assetType,
  'active': true,
  'name': 'APAR 01',
  'code': 'AP-01',
};
Json task({String assetType = type}) => {
  'id': taskId,
  'asset': asset(assetType: assetType),
  'status': 'pending',
  'priority': 'normal',
};
Matcher code(String value) =>
    isA<ApiError>().having((e) => e.code, 'code', value);
void main() {
  test('runtime setting normalizes bare domain and HTTPS API base', () {
    expect(runtimeApiBase('inspect.patroliqr.id'), base);
    expect(runtimeApiBase('https://inspect.patroliqr.id/'), base);
    expect(runtimeApiBase('$productionApiBase/'), base);
    expect(
      runtimeApiBase('https://demo.example.test:8443').toString(),
      'https://demo.example.test:8443/api/v1',
    );
  });
  test('runtime setting rejects unsafe or malformed server address', () {
    for (final input in [
      'https://inspect.',
      'http://inspect.patroliqr.id',
      'https://user@inspect.patroliqr.id',
      'https://inspect.patroliqr.id?x=1',
      'https://inspect.patroliqr.id/#a',
      'https://inspect.patroliqr.id/other',
      'https://inspect..id',
      'https://-inspect.id',
      'https://inspect .id',
      'https://inspect.patroliqr.id:70000',
      '//inspect.patroliqr.id',
    ]) {
      expect(
        () => runtimeApiBase(input),
        throwsA(code('invalid_base')),
        reason: input,
      );
    }
  });
  test(
    'server selection persists separately and corrupt stored setting does not fall back',
    () async {
      final vault = Memory(),
          pref = ServerPreference(vault, defaultBase: () => base);
      expect(await pref.read(), base);
      final newBase = runtimeApiBase('https://staging.example.test');
      await pref.save(newBase);
      expect(
        await ServerPreference(vault, defaultBase: () => base).read(),
        newBase,
      );
      vault.value = 'http://inspect.';
      await expectLater(pref.read(), throwsA(code('invalid_base')));
    },
  );
  test(
    'origin switch restoration never transmits token for past server',
    () async {
      final vault = Memory()
        ..value = jsonEncode({
          'base': base.toString(),
          'token': bearer,
          'tenant': tenant,
          'user': '1',
        });
      final api = Api(
        runtimeApiBase('https://another.example.test'),
        client: MockClient((r) async {
          fail('old token sent');
        }),
      );
      addTearDown(api.close);
      final s = Session(api, vault);
      await s.restore();
      expect(s.profile, isNull);
      expect(api.token, isNull);
      expect(vault.value, isNull);
    },
  );
  test(
    'active tenant types paginate and explicit selection persists',
    () async {
      var calls = 0;
      final api = Api(
        base,
        client: MockClient((r) async {
          calls++;
          expect(r.url.path, '/api/v1/tenants/$tenant/asset-types');
          expect(r.headers['authorization'], 'Bearer $bearer');
          return ok([
            {
              'id': calls == 1 ? type : otherType,
              'name': calls == 1 ? 'CO2' : 'FOAM',
              'code': 'AP',
            },
          ], more: calls == 1);
        }),
      )..token = bearer;
      addTearDown(api.close);
      final rows = await AparRepository(member(api)).types();
      expect(rows.map((r) => r['id']).toList(), [type, otherType]);
      final v = Memory();
      await AparTypePreference(v).save({type, otherType});
      expect(await AparTypePreference(v).read(), {type, otherType});
    },
  );
  test(
    'APAR request filters assigned tasks by chosen types, scanned asset, status and page',
    () async {
      final api = Api(
        base,
        client: MockClient((r) async {
          expect(r.url.path, '/api/v1/tenants/$tenant/tasks');
          final q = r.url.queryParameters;
          expect(q['asset_type_ids'], '$type,$otherType');
          expect(q['asset_id'], assetId);
          expect(q['status'], 'pending');
          expect(q['page'], '2');
          return ok([task()]);
        }),
      )..token = bearer;
      addTearDown(api.close);
      final result = await AparRepository(
        member(api),
      ).tasks({otherType, type}, assetId: assetId, status: 'pending', page: 2);
      expect(objects(result['data']).single['id'], taskId);
    },
  );
  test(
    'old server ignoring APAR filter fails closed and no empty-type request',
    () async {
      var calls = 0;
      final api = Api(
        base,
        client: MockClient((r) async {
          calls++;
          return ok([task(assetType: otherType)]);
        }),
      )..token = bearer;
      addTearDown(api.close);
      final repo = AparRepository(member(api));
      await expectLater(repo.tasks({}), throwsA(code('apar_type_required')));
      expect(calls, 0);
      await expectLater(
        repo.tasks({type}),
        throwsA(code('apar_filter_mismatch')),
      );
      expect(calls, 1);
    },
  );
  test(
    'QR lookup rejects unselected types and never starts execution',
    () async {
      final api = Api(
        base,
        client: MockClient((r) async {
          expect(r.url.path, '/api/v1/tenants/$tenant/qr/resolve');
          expect(r.method, 'POST');
          return ok(asset(assetType: otherType));
        }),
      )..token = bearer;
      addTearDown(api.close);
      final repo = AparRepository(member(api));
      await expectLater(
        repo.resolve('test QR', {type}),
        throwsA(code('apar_wrong_type')),
      );
      expect((await repo.resolve('test QR', {otherType}))['id'], assetId);
    },
  );
  testWidgets(
    'server settings requires successful check and explicit confirmation',
    (tester) async {
      Uri? saved, checked;
      await tester.pumpWidget(
        MaterialApp(
          theme: corporateTheme(),
          home: Scaffold(
            body: Builder(
              builder: (c) => TextButton(
                onPressed: () => Navigator.push(
                  c,
                  MaterialPageRoute(
                    builder: (_) => ServerSettingsPage(
                      current: base,
                      probe: (u) async {
                        checked = u;
                      },
                      onSave: (u) async {
                        saved = u;
                      },
                    ),
                  ),
                ),
                child: const Text('Open'),
              ),
            ),
          ),
        ),
      );
      await tester.tap(find.text('Open'));
      await tester.pumpAndSettle();
      await tester.enterText(find.byType(TextField), 'staging.example.test');
      final save = find.byKey(const ValueKey('save-server'));
      await tester.ensureVisible(save);
      expect(tester.widget<FilledButton>(save).onPressed, isNull);
      await tester.ensureVisible(find.text('Test connection'));
      await tester.tap(find.text('Test connection'));
      await tester.pumpAndSettle();
      expect(checked, runtimeApiBase('staging.example.test'));
      await tester.ensureVisible(save);
      await tester.tap(save);
      await tester.pumpAndSettle();
      expect(saved, isNull);
      await tester.tap(find.text('Use'));
      await tester.pumpAndSettle();
      expect(saved, checked);
      expect(find.text('Open'), findsOneWidget);
    },
  );
  testWidgets(
    'APAR screen uses selected type, opens assigned tasks and exposes scan',
    (tester) async {
      final api = Api(
        base,
        client: MockClient((r) async {
          if (r.url.path.endsWith('/asset-types'))
            return ok([
              {'id': type, 'name': 'CO2', 'code': 'CO2', 'category': 'APAR'},
            ]);
          expect(r.url.queryParameters['asset_type_ids'], type);
          return ok([task()]);
        }),
      )..token = bearer;
      addTearDown(api.close);
      final s = member(api), v = Memory();
      final pref = AparTypePreference(v);
      await pref.save({type});
      await tester.pumpWidget(
        MaterialApp(
          theme: corporateTheme(),
          home: AparPage(session: s, preference: pref),
        ),
      );
      await tester.pumpAndSettle();
      expect(find.text('Scan extinguisher QR'), findsOneWidget);
      expect(find.text('APAR 01'), findsOneWidget);
      expect(tester.takeException(), isNull);
    },
  );
}
