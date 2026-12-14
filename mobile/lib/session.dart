import 'dart:convert';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api.dart';

abstract class Vault {
  Future<String?> read();
  Future<void> write(String value);
  Future<void> clear();
}
class SecureVault implements Vault {
  final _storage = const FlutterSecureStorage();
  final String _key;
  SecureVault({String key = 'inspectra.mobile.session.v1'}) : _key=key;
  @override
  Future<String?> read() => _storage.read(key: _key);
  @override
  Future<void> write(String value) => _storage.write(key: _key,value:value);
  @override
  Future<void> clear() => _storage.delete(key: _key);
}

class Session {
  final Api api;
  final Vault vault;
  Json? profile;
  // A network failure after unlocking the saved vault permits only offline capture.
  String? offlineBinding;
  String? offlineTenant;
  String _binding(String tenant,String user)=>jsonEncode([api.base.toString(),tenant,user]);
  Session(this.api,this.vault);
  String get tenant => id(object(profile!['tenant'])['id']);
  String get tenantPath => '/tenants/$tenant';
  String get role => string(object(profile!['tenant'])['role']);

  Future<void> restore() async {
    offlineBinding=null;offlineTenant=null;
    final stored = await vault.read();
    if (stored == null) { api.token=null; profile=null; return; }
    Json record;
    try { record=object(jsonDecode(stored)); } catch (_) { await clear(); return; }
    if (record['base'] != api.base.toString() ||
        !RegExp(r'^inspectra_[a-f0-9]{64}$').hasMatch(string(record['token']))) {
      await clear(); return;
    }
    String tenantId;
    try{tenantId=id(record['tenant']);}catch(_){await clear();return;}
    final userId=string(record['user']);
    if(userId.isEmpty){await clear();return;}
    api.token = string(record['token']);
    try {
      final me = await api.data('GET','/me');
      if(id(object(me['tenant'])['id']) != record['tenant'] ||
          string(object(me['user'])['id']) != record['user']) {
        await clear();
        throw const ApiError(0,'session_mismatch');
      }
      profile = me;offlineTenant=tenantId;offlineBinding=_binding(tenantId,userId);
    } on ApiError catch(e) {
      if (e.status == 401) { await clear(); return; }
      if(e.status==0&&const ['network','timeout'].contains(e.code)){
        offlineTenant=tenantId;offlineBinding=_binding(tenantId,userId);
      }
      rethrow;
    }
  }

  Future<void> login(String email,String password,String device,{String? tenant}) async {
    final result=await api.data('POST','/auth/login',authenticated:false,
      body:{'email':email,'password':password,'device_name':device,
        if(tenant!=null)'tenant_id':id(tenant)});
    final token=string(result['access_token']);
    if(!RegExp(r'^inspectra_[a-f0-9]{64}$').hasMatch(token)) {
      throw const ApiError(0,'invalid_response');
    }
    api.token=token;
    try {
      final expected=id(object(result['tenant'])['id']);
      Json me;
      try {
        me=await api.data('GET','/me',invalidateOnUnauthorized:false);
      } on ApiError catch(e) {
        if(e.status==401) throw const ApiError(401,'session_verification_failed');
        rethrow;
      }
      if(id(object(me['tenant'])['id'])!=expected || (tenant!=null && tenant!=expected) ||
          string(object(me['user'])['id'])!=string(object(result['user'])['id'])) {
        throw const ApiError(0,'session_mismatch');
      }
      try {
        await vault.write(jsonEncode({'base':api.base.toString(),'token':token,
          'tenant':expected,'user':string(object(me['user'])['id'])}));
      } catch (_) {
        throw const ApiError(0,'secure_storage_failed');
      }
      profile=me;offlineTenant=expected;offlineBinding=_binding(expected,string(object(me['user'])['id']));
    } catch (_) {
      try {
        if(api.token==token) await api.data('POST','/auth/logout',body:{},invalidateOnUnauthorized:false);
      } catch (_) {}
      try { await clear(); } catch (_) {}
      rethrow;
    }
  }

  Future<void> logout({bool all=false}) async {
    await api.data('POST',all?'/auth/logout-all':'/auth/logout',body:{});
    await clear();
  }

  Future<void> clear() async {
    profile=null;offlineBinding=null;offlineTenant=null;
    api.token=null;
    await vault.clear();
  }
}
