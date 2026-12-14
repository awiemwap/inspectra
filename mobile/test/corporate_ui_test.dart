import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/main.dart';
import 'package:inspectra_mobile/theme.dart';

class EmptyVault implements Vault {
  @override
  Future<String?> read() async => null;
  @override
  Future<void> write(String value) async {}
  @override
  Future<void> clear() async {}
}

void main() {
  testWidgets(
    'corporate login scrolls on a small phone and probes without credentials',
    (tester) async {
      tester.view.physicalSize = const Size(360, 720);
      tester.view.devicePixelRatio = 1;
      addTearDown(tester.view.resetPhysicalSize);
      addTearDown(tester.view.resetDevicePixelRatio);
      var requests = 0;
      final api = Api(
        validatedBase(productionApiBase),
        client: MockClient((r) async {
          requests++;
          expect(r.url.path, '/api/v1/me');
          expect(r.headers.containsKey('authorization'), false);
          return http.Response(
            '{"error":{"code":"unauthenticated","details":{}}}',
            401,
          );
        }),
      );
      addTearDown(api.close);
      await tester.pumpWidget(
        MaterialApp(
          theme: corporateTheme(),
          home: LoginPage(
            session: Session(api, EmptyVault()),
            onLogin: () {},
            onLanguage: () {},
          ),
        ),
      );
      expect(find.text('INSPECTRA'), findsOneWidget);
      final check = find.text('Test server connection');
      await tester.ensureVisible(check);
      await tester.pumpAndSettle();
      await tester.tap(check);
      await tester.pumpAndSettle();
      expect(requests, 1);
      expect(
        find.text('API is reachable. Sign-in is still required.'),
        findsOneWidget,
      );
      expect(tester.takeException(), isNull);
    },
  );
  testWidgets('status pill and action tile render within narrow card', (
    tester,
  ) async {
    var tapped = false;
    await tester.pumpWidget(
      MaterialApp(
        theme: corporateTheme(),
        home: Scaffold(
          body: Center(
            child: SizedBox(
              width: 160,
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const StatusPill(
                    'In progress',
                    icon: Icons.schedule,
                    color: Corporate.amber,
                  ),
                  ActionTile(
                    icon: Icons.qr_code_scanner,
                    label: 'Scan asset QR',
                    onTap: () => tapped = true,
                  ),
                ],
              ),
            ),
          ),
        ),
      ),
    );
    await tester.tap(find.text('Scan asset QR'));
    expect(tapped, true);
    expect(tester.takeException(), isNull);
  });
}
