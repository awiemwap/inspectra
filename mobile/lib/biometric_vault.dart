import 'dart:convert';
import 'package:flutter/services.dart';
import 'api.dart';
import 'session.dart';

/// The saved credential is a server-issued revocable bearer, not the password.
/// In biometric mode, the ciphertext is unusable without an auth-per-use
/// AndroidKeyStore operation. UI cancellation never falls back to plaintext.
class BiometricVault implements Vault {
  final Vault storage;
  final MethodChannel channel;
  bool remember=true;
  bool biometric=false;
  bool unlockOnce=false;
  BiometricVault(this.storage,{this.channel=const MethodChannel('id.inspectra/field')});
  Future<bool> available() async {
    try{return await channel.invokeMethod<bool>('biometricAvailable')==true;}catch(_){return false;}
  }
  @override
  Future<String?> read() async {
    final saved=await storage.read();
    if(saved==null)return null;
    Json decoded;
    try{decoded=object(jsonDecode(saved));}catch(_){await clear();return null;}
    if(decoded['format']!='biometric-v1')return saved;
    final grant=unlockOnce;unlockOnce=false;
    if(!grant)throw const ApiError(0,'biometric_required');
    try{
      final plain=await channel.invokeMethod<String>('biometricDecrypt',{'ciphertext':decoded['ciphertext'],'iv':decoded['iv']});
      if(plain==null||plain.isEmpty)throw const ApiError(0,'biometric_required');
      return plain;
    }catch(_){throw const ApiError(0,'biometric_required');}
  }
  @override
  Future<void> write(String value) async {
    if(!remember){await clear();return;}
    if(!biometric){await storage.write(value);return;}
    await storage.clear();
    try{
      final result=object(await channel.invokeMethod('biometricEncrypt',{'value':value}));
      if(string(result['ciphertext']).isEmpty||string(result['iv']).isEmpty)throw const ApiError(0,'secure_storage_failed');
      await storage.write(jsonEncode({'format':'biometric-v1','ciphertext':result['ciphertext'],'iv':result['iv']}));
    }catch(_){await clear();throw const ApiError(0,'secure_storage_failed');}
  }
  @override
  Future<void> clear() async {
    unlockOnce=false;
    await storage.clear(); // Existing secure store is authoritative; no plaintext fallback.
    try{await channel.invokeMethod('biometricClear');}catch(_){}
  }
}
