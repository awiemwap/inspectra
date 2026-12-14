import 'dart:async';
import 'dart:convert';
import 'package:flutter/foundation.dart';
import 'api.dart';
import 'session.dart';

String offlineNow()=>DateTime.now().toUtc().toIso8601String();
bool offlineNetworkError(Object e)=>e is ApiError&&e.uncertain;
/// Encrypted store per previously authenticated server/tenant/user. No password
/// or duplicate bearer. The normal authenticated session is never restored offline.
class OfflineClient extends ChangeNotifier {
  final Session session;
  final String binding;
  final Vault vault;
  final String tenant;
  final List<Json> _records=[];
  List<Json> get records=>List.unmodifiable(_records);
  Future<void> _writes=Future.value();
  Timer? _timer;
  bool loaded=false,closed=false,syncing=false,storageFailed=false;
  Object? error;
  static const maxLocalBytes=6000000;
  OfflineClient(this.session,{Vault? storage}):
    binding=session.offlineBinding!,
    tenant=session.offlineTenant!,
    vault=storage??SecureVault(key:'inspectra.offline.v1.'+base64Url.encode(utf8.encode(session.offlineBinding!)));
  bool get valid=>!closed&&session.offlineBinding==binding;
  bool get online=>valid&&session.profile!=null&&session.api.token!=null;
  String get path=>'/tenants/$tenant/field/offline';
  void emit(){if(valid)notifyListeners();}
  Future<void> init()async{
    try{
      final saved=await vault.read();
      if(!valid)return;
      if(saved!=null){
        final decoded=object(jsonDecode(saved));
        if(decoded['binding']!=binding)throw const ApiError(0,'session_mismatch');
        _records.addAll(objects(decoded['records']));
      }
      loaded=true;
    }catch(e){storageFailed=true;error=const ApiError(0,'secure_storage_failed');}
    emit();
    if(valid&&loaded){
      _timer=Timer.periodic(const Duration(seconds:30),(_)=>sync());
      if(online)unawaited(sync());
    }
  }
  Json? find(String key){for(final r in _records){if(r['key']==key)return r;}return null;}
  int get unsynced=>_records.where((r)=>const ['preparing','draft','queued'].contains(r['state'])).length;
  Future<void> replace(Json record)async{
    if(!valid||!loaded)throw const ApiError(0,'secure_storage_failed');
    final list=_records.map((r)=>r['key']==record['key']?record:r).toList();
    if(!list.any((r)=>r['key']==record['key']))list.add(record);
    await _commit(list);
  }
  Future<void> _commit(List<Json> list)async{
    final encoded=jsonEncode({'binding':binding,'records':list});
    if(utf8.encode(encoded).length>maxLocalBytes)throw const ApiError(0,'offline_storage_full');
    _records..clear()..addAll(list);
    final future=_writes.then((_)=>vault.write(encoded));
    _writes=future.then<void>((_){},onError:(Object _,StackTrace __){});
    try{await future;storageFailed=false;}catch(_){storageFailed=true;error=const ApiError(0,'secure_storage_failed');throw error!;}
    finally{emit();}
  }
  Future<void> retryStorage()async{if(loaded&&valid)await _commit(List<Json>.from(_records));}
  Future<void> flush()async{await _writes;if(storageFailed)throw const ApiError(0,'secure_storage_failed');}
  Future<void> prepare(String kind,{String? taskId})async{
    if(!online)throw const ApiError(0,'network');
    if(unsynced>=12)throw const ApiError(0,'offline_limit');
    final key=operationId();
    await replace({'key':key,'state':'preparing','request':{'request_id':key,'kind':kind,if(taskId!=null)'task_id':id(taskId)}});
    await resumePrepare(key);
  }
  Future<void> resumePrepare(String key)async{
    if(!online)throw const ApiError(0,'network');
    final r=find(key);if(r==null||r['state']!='preparing')return;
    final permit=await session.api.data('POST',path,body:object(r['request']));
    if(!valid)return;
    final snapshot=object(permit['snapshot']);
    if(permit['status']!='prepared'||!const ['inspection','patrol'].contains(permit['kind'])||objects(snapshot['checkpoints']).isEmpty)throw const ApiError(0,'invalid_response');
    id(permit['id']);
    await replace({...r,'state':'draft','permit':permit,'checks':<Json>[],'answers':<String,dynamic>{}});
  }
  Future<void> remove(String key) async {
    final r=find(key);if(r==null)return;
    if(r['state']=='queued'){
      if(!online||r['blocked']!=true||syncing)throw const ApiError(409,'operation_conflict');
      final permitId=id(object(r['permit'])['id']);
      final status=await session.api.data('GET','$path/'+permitId);
      if(const ['pending_review','accepted','rejected'].contains(status['status'])){
        await replace({'key':key,'state':'receipt','title':object(object(r['permit'])['snapshot'])['title'],'permit_id':permitId,'receipt':status});
        return;
      }
      if(status['status']=='prepared')await session.api.data('DELETE','$path/'+permitId);
      else if(status['status']!='cancelled')throw const ApiError(409,'operation_conflict');
    }
    if(r['state']=='draft'&&online){
      final p=object(r['permit']);
      await session.api.data('DELETE','$path/'+id(p['id']));
    }
    await _commit(_records.where((e)=>e['key']!=key).toList());
  }
  Future<void> queue(String key)async{
    final r=find(key);if(r==null||r['state']!='draft')return;
    // Source fields retained once, not duplicated in a second payload.
    await replace({...r,'state':'queued','finished_at':offlineNow()});
    if(online)unawaited(sync());
  }
  Future<void> sync({bool retry=false})async{
    if(!online||!loaded||syncing||storageFailed)return;
    syncing=true;error=null;emit();
    try{
      await flush();
      for(final key in _records.map((r)=>string(r['key'])).toList()){
        if(!online)break;
        final r=find(key);if(r==null)continue;
        if(r['state']=='queued'&&(retry||r['blocked']!=true)){
          final permit=object(r['permit']);
          try{
            final receipt=await session.api.data('POST','$path/'+id(permit['id'])+'/sync',body:{
              'started_at':r['started_at'],'finished_at':r['finished_at'],'checks':r['checks'],'answers':r['answers']});
            if(!valid)return;
            if(receipt['id']!=permit['id']||!const ['pending_review','accepted','rejected'].contains(receipt['status']))throw const ApiError(0,'invalid_response');
            await replace({'key':key,'state':'receipt','title':object(permit['snapshot'])['title'],'permit_id':permit['id'],'receipt':receipt});
          }catch(e){
            if(!valid)return;
            if(storageFailed){error=e;break;}
            error=e;
            if(offlineNetworkError(e))break;
            await replace({...r,'blocked':true,'last_error':e is ApiError?e.code:'request_failed'});
          }
        }else if(r['state']=='receipt'&&object(r['receipt'])['status']=='pending_review'){
          try{
            final receipt=await session.api.data('GET','$path/'+id(r['permit_id']));
            if(valid&&receipt['id']==r['permit_id'])await replace({...r,'receipt':receipt});
          }catch(e){if(offlineNetworkError(e))break;}
        }
      }
    }catch(e){error=e;}
    finally{syncing=false;emit();}
  }
  @override void dispose(){closed=true;_timer?.cancel();super.dispose();}
}
