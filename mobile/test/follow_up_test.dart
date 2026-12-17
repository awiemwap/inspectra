import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/follow_up.dart';
import 'package:inspectra_mobile/session.dart';
import 'apar_server_test.dart' show Memory,tenant,assetId,bearer,base;

Json anomaly({bool manager=false})=>{'id':assetId,'asset_id':assetId,'asset_code':'AP-01',
  'asset_name':'APAR Hall','question':'Condition','actual':'fail','status':'open',
  'opened_at':'2026-12-14T05:00:00Z','can_repair':manager,'can_reinspect':manager};
Session member(Api api,{bool manager=false})=>Session(api,Memory())..profile={'user':{'id':1},'tenant':{'id':tenant,'role':manager?'supervisor':'inspector'}};
void main(){
  testWidgets('inspector sees original anomaly but no write actions',(tester)async{
    final api=Api(base,client:MockClient((r)async{
      expect(r.method,'GET');
      expect(r.url.path,'/api/v1/tenants/$tenant/follow-ups/$assetId');
      return http.Response(jsonEncode({'data':anomaly()}),200);
    }))..token=bearer;
    addTearDown(api.close);
    await tester.pumpWidget(MaterialApp(home:FollowUpDetail(session:member(api),findingId:assetId)));
    await tester.pumpAndSettle();
    expect(find.text('APAR Hall'),findsOneWidget);
    expect(find.text('Original result'),findsOneWidget);
    expect(find.text('Mark repaired'),findsNothing);
    expect(find.text('Assign reinspection'),findsNothing);
  });
  testWidgets('manager records repair with operation id, then reloads state',(tester)async{
    var closed=false;var writes=0;
    final api=Api(base,client:MockClient((r)async{
      if(r.method=='POST'){
        writes++;
        expect(r.url.path,'/api/v1/tenants/$tenant/follow-ups/$assetId/repair');
        final body=jsonDecode(r.body) as Map;
        expect(body['note'],'Replaced seal');
        expect(body['operation_id'],isA<String>());
        closed=true;
      }
      return http.Response(jsonEncode({'data':{...anomaly(manager:!closed),if(closed)'status':'closed',if(closed)'resolution_method':'manual',if(closed)'resolution_note':'Replaced seal'}}),200);
    }))..token=bearer;
    addTearDown(api.close);
    await tester.pumpWidget(MaterialApp(home:FollowUpDetail(session:member(api,manager:true),findingId:assetId)));
    await tester.pumpAndSettle();
    final repair=find.text('Mark repaired').first;
    await tester.scrollUntilVisible(repair,200,scrollable:find.byType(Scrollable).first);
    await tester.tap(repair);await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextFormField),'Replaced seal');
    await tester.tap(find.text('Save'));await tester.pumpAndSettle();
    expect(writes,1);
    expect(closed,true);
    expect(find.text('Mark repaired'),findsNothing);
  });
}
