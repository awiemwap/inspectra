import 'dart:async';
import 'dart:convert';
import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api.dart';
import 'session.dart';

/// No Firebase initialization or permission prompt until the signed-in user opts in.
class FieldClient extends ChangeNotifier with WidgetsBindingObserver {
  final Session session;
  final VoidCallback onMessage;
  final _store=const FlutterSecureStorage();
  StreamSubscription<String>? _rotation;
  StreamSubscription<RemoteMessage>? _messages;
  Timer? _timer;
  Future<void>? _refreshWrite;
  Json settings={};
  Object? error,pushError;
  bool enabled=false,registered=false,pushBusy=false,closed=false,loading=false;
  String get path=>'${session.tenantPath}/field';
  String get _key { final uid=object(session.profile!['user'])['id'];final binding='${session.api.base}:${session.tenant}:$uid';return 'inspectra.push.'+base64Url.encode(utf8.encode(binding));}
  final String? bearer;
  FieldClient(this.session,{required this.onMessage}):bearer=session.api.token;
  bool get valid=>!closed&&session.profile!=null&&session.api.token==bearer;
  void emit(){if(valid)notifyListeners();}
  Future<void> init() async {
    WidgetsBinding.instance.addObserver(this);
    await refresh();
    if(!valid)return;
    try{enabled=await _store.read(key:_key)=='1';}catch(_){}
    if(valid)_timer=Timer.periodic(const Duration(seconds:15),(_)=>refresh());
    if(valid&&enabled&&settings['push_enabled']==true)await activate(prompt:false);
  }
  Future<void> refresh() async {
    if(!valid||loading)return;loading=true;
    try{
      final value=await session.api.data('GET','$path/settings');
      if(valid){settings=value;error=null;}
    }catch(e){if(valid){if(e is! ApiError||!const ['network','timeout'].contains(e.code))settings={};error=e;}}
    finally{loading=false;emit();}
  }
  Future<FirebaseMessaging> _firebase() async {
    try {
      if(Firebase.apps.isEmpty)await Firebase.initializeApp();
      final expected=string(settings['firebase_project']);
      if(expected.isNotEmpty&&Firebase.app().options.projectId!=expected)throw const ApiError(0,'push_project_mismatch');
      return FirebaseMessaging.instance;
    } on ApiError {rethrow;} catch(_){throw const ApiError(0,'push_firebase_init');}
  }
  Future<void> _register(String registration) async {
    if(!valid||!enabled)return;
    await session.api.data('PUT','$path/push',body:{'registration':registration});
    if(valid){registered=true;pushError=null;emit();}
  }
  Future<void> activate({bool prompt=true}) async {
    if(!valid||pushBusy||settings['push_enabled']!=true)return;
    pushBusy=true;pushError=null;emit();
    var stage='push_firebase_init';
    try{
      if(settings['push_configured']==false)throw const ApiError(0,'push_backend_config');
      final messaging=await _firebase();
      if(!valid)return;
      stage='push_permission';
      final permission=prompt?await messaging.requestPermission():await messaging.getNotificationSettings();
      if(permission.authorizationStatus!=AuthorizationStatus.authorized&&permission.authorizationStatus!=AuthorizationStatus.provisional)
        throw const ApiError(0,'push_permission');
      if(!valid)return;
      stage='secure_storage_failed';
      if(prompt)await _store.write(key:_key,value:'1');
      enabled=true;
      stage='push_token_failed';
      await messaging.setAutoInitEnabled(true);
      final registration=await messaging.getToken().timeout(const Duration(seconds:25));
      if(registration==null||registration.isEmpty)throw const ApiError(0,'push_unavailable');
      stage='push_register_failed';
      await _register(registration);
      await _rotation?.cancel();await _messages?.cancel();
      if(!valid)return;
      _rotation=messaging.onTokenRefresh.listen((t)async{
        if(!valid||!enabled||pushBusy)return;
        try{await (_refreshWrite=_register(t));}catch(e){if(valid){pushError=e;registered=false;emit();}}
      },onError:(_) {if(valid){pushError=const ApiError(0,'push_unavailable');registered=false;emit();}});
      _messages=FirebaseMessaging.onMessage.listen((_){if(valid&&enabled)onMessage();});
    }catch(e){if(valid){registered=false;pushError=e is ApiError?e:ApiError(0,stage);}}
    finally{pushBusy=false;emit();}
  }
  Future<bool> testPush() async {
    if(!valid||!registered||pushBusy)return false;
    pushBusy=true;pushError=null;emit();
    try{
      final result=await session.api.data('POST','$path/push/test',body:{});
      return valid&&result['accepted_by_fcm']==true;
    }catch(e){if(valid)pushError=e;return false;}
    finally{pushBusy=false;emit();}
  }
  Future<void> deactivate() async {
    if(!valid||pushBusy)return;
    pushBusy=true;pushError=null;final previous=enabled;enabled=false;emit();
    try{
      try{await _refreshWrite;}catch(_){}
      await session.api.data('DELETE','$path/push');
      if(!valid)return;
      enabled=false;registered=false;await _store.delete(key:_key);
      await _rotation?.cancel();await _messages?.cancel();
      try{final messaging=await _firebase();await messaging.setAutoInitEnabled(false);await messaging.deleteToken();}catch(_){}
    }catch(e){if(valid){pushError=e;enabled=previous;}}
    finally{pushBusy=false;emit();}
  }
  @override
  void didChangeAppLifecycleState(AppLifecycleState state){
    if(state==AppLifecycleState.resumed&&valid)refresh();
  }
  @override
  void dispose(){WidgetsBinding.instance.removeObserver(this);closed=true;_timer?.cancel();_rotation?.cancel();_messages?.cancel();super.dispose();}
}
