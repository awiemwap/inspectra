import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:inspectra_mobile/api.dart';
import 'package:inspectra_mobile/asset_profile.dart';
import 'package:inspectra_mobile/session.dart';
import 'apar_server_test.dart' show Memory, tenant, assetId, bearer, base;

Json profile({String recordId=assetId,int page=1,bool available=true})=>{
  'id':recordId,'name':'APAR Hall','code':'AP-01','company':'BI Kediri','category':'Fire',
  'type':'CO2','site':'Kediri','area':'Hall','expiry_date':'2026-12-20','expiry_status':'due_soon',
  'attributes':[{'label':'Capacity','value':6,'unit':'kg'}],
  'history_available':available,'from':'2025-12-14','through':'2026-12-14',
  'history':available?[{'date':'2026-12-12','reviewed':'2026-12-13','result':'attention','pass':2,'fail':1,'na':0}]:[],
  'page':page,'has_more':false,'limited':false,
};
Session member(Api api)=>Session(api,Memory())..profile={'user':{'id':1},'tenant':{'id':tenant,'role':'inspector'}};
http.Response response(Json p)=>http.Response(jsonEncode({'data':p}),200);
void main(){
  test('profile requests authenticated scoped GET and explicit page',()async{
    final api=Api(base,client:MockClient((r)async{
      expect(r.method,'GET');expect(r.url.path,'/api/v1/tenants/$tenant/assets/$assetId/inspection-profile');
      expect(r.url.queryParameters['page'],'2');expect(r.headers['authorization'],'Bearer $bearer');
      return response(profile(page:2));
    }))..token=bearer;
    addTearDown(api.close);
    final result=await AssetProfileRepository(member(api)).load(assetId,page:2);
    expect(result['expiry_status'],'due_soon');expect(objects(result['history']).single['fail'],1);
  });
  test('profile rejects another asset or ignored page',()async{
    final api=Api(base,client:MockClient((r)async=>response(profile())))..token=bearer;
    addTearDown(api.close);
    await expectLater(AssetProfileRepository(member(api)).load(assetId,page:2),throwsA(isA<ApiError>()));
    await expectLater(AssetProfileRepository(member(api)).load(tenant),throwsA(isA<ApiError>()));
  });
  testWidgets('detail displays actual identity, expiry and history with task return',(tester)async{
    final api=Api(base,client:MockClient((r)async=>response(profile())))..token=bearer;
    addTearDown(api.close);
    await tester.pumpWidget(MaterialApp(home:AssetProfilePage(session:member(api),assetId:assetId,showTaskReturn:true)));
    await tester.pumpAndSettle();
    expect(find.text('APAR Hall'),findsOneWidget);
    expect(find.text('Due within 30 days'),findsOneWidget);
    // History and button are below the identity card; use scrolling rather than fake entries.
    await tester.scrollUntilVisible(find.text('Needs attention'),350,scrollable:find.byType(Scrollable).first);
    expect(find.text('Fail: 1'),findsOneWidget);
    await tester.scrollUntilVisible(find.text('Continue to inspection tasks'),350,scrollable:find.byType(Scrollable).first);
    expect(find.text('Continue to inspection tasks'),findsOneWidget);
  });
}
