import 'dart:convert';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/session.dart';
import 'package:inspectra_mobile/offline_client.dart';

class MemoryOfflineVault implements Vault {
  String? value;
  @override Future<String?> read()async=>value;
  @override Future<void> write(String v)async{value=v;}
  @override Future<void> clear()async{value=null;}
}
const tenant='01m9f4n8554yk8d1ese56a4p4x';
const permit='01m9f4n8554yk8d1ese56a4p4y';
http.Response ok(Json data)=>http.Response(jsonEncode({'data':data}),200);
void main(){
  test('prepared package persists when app reopens without verified online session',()async{
    final vault=MemoryOfflineVault();
    final api=Api(validatedBase(productionApiBase),client:MockClient((_)async=>ok({
      'id':permit,'status':'prepared','kind':'patrol','snapshot':{'title':'Patrol','checkpoints':[{'id':tenant}]},
    })))..token='test';
    final s=Session(api,MemoryOfflineVault())..offlineBinding='scope'..offlineTenant=tenant..profile={'user':{'id':1}};
    final first=OfflineClient(s,storage:vault);await first.init();await first.prepare('patrol');expect(first.unsynced,1);first.dispose();
    s.profile=null;
    final recovery=OfflineClient(s,storage:vault);await recovery.init();
    expect(recovery.online,false);expect(recovery.records.single['state'],'draft');
    expect(recovery.unsynced,1);recovery.dispose();api.close();
  });
  test('queue retains exact evidence on network error and shrinks to receipt only after acknowledgment',()async{
    final vault=MemoryOfflineVault();
    final bodies=<String>[];
    final api=Api(validatedBase(productionApiBase),client:MockClient((r)async{
      bodies.add(r.body);
      if(bodies.length==1)throw http.ClientException('disconnected');
      return ok({'id':permit,'status':'pending_review'});
    }))..token='test';
    final s=Session(api,MemoryOfflineVault())..offlineBinding='scope'..offlineTenant=tenant;
    final c=OfflineClient(s,storage:vault);await c.init();
    await c.replace({'key':'local','state':'draft','permit':{'id':permit,'snapshot':{'title':'APAR'}},
      'started_at':'2026-12-14T05:00:00Z','checks':[{'qr':'private qr','sample':null}],'answers':{'q':'pass'}});
    await c.queue('local');expect(c.records.single['state'],'queued');expect(vault.value,contains('private qr'));
    s.profile={'user':{'id':1}};
    await c.sync();expect(c.records.single['state'],'queued');
    await c.sync();expect(c.records.single['state'],'receipt');expect(bodies[0],bodies[1]);expect(vault.value,isNot(contains('private qr')));
    c.dispose();api.close();
  });
  test('a different local identity cannot load another user queue',()async{
    final vault=MemoryOfflineVault()..value=jsonEncode({'binding':'other','records':[]});
    final api=Api(validatedBase(productionApiBase));
    final s=Session(api,MemoryOfflineVault())..offlineBinding='scope'..offlineTenant=tenant;
    final c=OfflineClient(s,storage:vault);await c.init();
    expect(c.loaded,false);expect(c.storageFailed,true);expect(c.records,isEmpty);
    c.dispose();api.close();
  });
}
