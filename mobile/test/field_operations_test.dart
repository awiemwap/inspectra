import 'dart:convert';
import 'package:flutter/services.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/biometric_vault.dart';
import 'package:inspectra_mobile/field_client.dart';
import 'package:inspectra_mobile/field_panel.dart';
class TestFieldVault implements Vault {
  String? value;
  @override Future<String?> read()async=>value;
  @override Future<void> write(String v)async{value=v;}
  @override Future<void> clear()async{value=null;}
}
const channel=MethodChannel('id.inspectra/field');
const tenant='01m9f4n8554yk8d1ese56a4p4x';
void main(){
  TestWidgetsFlutterBinding.ensureInitialized();
  final messenger=TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger;
  tearDown(()=>messenger.setMockMethodCallHandler(channel,null));
  test('biometric credential encrypted and cannot be read without explicit unlock',()async{
    final store=TestFieldVault(),vault=BiometricVault(store,channel:channel)..biometric=true;
    var decrypts=0;
    messenger.setMockMethodCallHandler(channel,(call)async{
      if(call.method=='biometricEncrypt')return {'ciphertext':'opaque','iv':'iv'};
      if(call.method=='biometricDecrypt'){decrypts++;return '{"token":"test-only"}';}
      return null;
    });
    await vault.write('{"token":"test-only"}');
    expect(store.value,contains('biometric-v1'));expect(store.value,isNot(contains('test-only')));
    await expectLater(vault.read(),throwsA(isA<ApiError>()));expect(decrypts,0);
    vault.unlockOnce=true;expect(await vault.read(),'{"token":"test-only"}');
    await expectLater(vault.read(),throwsA(isA<ApiError>()));expect(decrypts,1);
  });
  test('cancelled biometric enrollment cannot persist plaintext',()async{
    final store=TestFieldVault(),vault=BiometricVault(store,channel:channel)..biometric=true;
    messenger.setMockMethodCallHandler(channel,(call)async{if(call.method=='biometricEncrypt')throw PlatformException(code:'cancelled');return null;});
    await expectLater(vault.write('secret-token'),throwsA(isA<ApiError>()));expect(store.value,isNull);
  });
  test('session-only option stores nothing and logout clears biometric envelope',()async{
    final store=TestFieldVault(),vault=BiometricVault(store,channel:channel)..remember=false;
    messenger.setMockMethodCallHandler(channel,(_)async=>null);
    await vault.write('secret-token');expect(store.value,isNull);
    await store.write('{"format":"biometric-v1","ciphertext":"opaque"}');await vault.clear();expect(store.value,isNull);
  });
  test('field settings scoped by signed-in tenant, refresh never registers push automatically',()async{
    var requests=0;
    final api=Api(validatedBase(productionApiBase),client:MockClient((r)async{
      requests++;expect(r.url.path,'/api/v1/tenants/$tenant/field/settings');expect(r.method,'GET');
      return http.Response(jsonEncode({'data':{'patrol_enabled':true,'announcement':'Test','push_enabled':false}}),200);
    }))..token='inspectra_'+List.filled(64,'a').join();
    final s=Session(api,TestFieldVault())..profile={'tenant':{'id':tenant,'role':'inspector'},'user':{'id':1}};
    final client=FieldClient(s,onMessage:(){});await client.refresh();
    expect(client.settings['announcement'],'Test');expect(client.registered,false);expect(requests,1);
    client.dispose();api.close();
  });
  testWidgets('announcement text visible and full text available on tap',(tester)async{
    const announcement='Briefing keselamatan untuk seluruh petugas di area operasional hari ini.';
    await tester.pumpWidget(const MaterialApp(home:Scaffold(body:SizedBox(width:270,child:ScrollingAnnouncement(text:announcement)))));
    await tester.pump(const Duration(milliseconds:400));
    await tester.tap(find.byType(ScrollingAnnouncement));await tester.pump(const Duration(milliseconds:500));
    expect(find.text(announcement),findsWidgets);
    await tester.pumpWidget(const SizedBox());await tester.pump();
  });
}
