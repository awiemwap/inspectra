package id.inspectra.inspectra_mobile

import android.os.Bundle
import android.os.Build
import android.os.CancellationSignal
import android.view.WindowManager
import android.hardware.biometrics.BiometricManager
import android.hardware.biometrics.BiometricPrompt
import android.security.keystore.KeyGenParameterSpec
import android.security.keystore.KeyProperties
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.util.Base64
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodChannel
import java.io.ByteArrayOutputStream
import java.security.KeyStore
import javax.crypto.Cipher
import javax.crypto.KeyGenerator
import javax.crypto.SecretKey
import javax.crypto.spec.GCMParameterSpec
import kotlin.math.max
import kotlin.math.roundToInt

class MainActivity: FlutterActivity() {
    private val alias = "inspectra.session.biometric.v1"
    private var promptBusy = false
    private var signal: CancellationSignal? = null
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        if ((applicationInfo.flags and android.content.pm.ApplicationInfo.FLAG_DEBUGGABLE) == 0) {
            window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
        }
    }
    override fun configureFlutterEngine(engine: FlutterEngine) {
        super.configureFlutterEngine(engine)
        MethodChannel(engine.dartExecutor.binaryMessenger, "id.inspectra/field").setMethodCallHandler { call, result ->
            try {
                when(call.method) {
                    "biometricAvailable" -> result.success(available())
                    "biometricClear" -> {
                        signal?.cancel()
                        store().deleteEntry(alias)
                        result.success(null)
                    }
                    "biometricEncrypt" -> {
                        val value=call.argument<String>("value") ?: throw IllegalArgumentException()
                        if(value.length>8192) throw IllegalArgumentException()
                        authenticate(true,value,null,result)
                    }
                    "biometricDecrypt" -> {
                        val value=call.argument<String>("ciphertext") ?: throw IllegalArgumentException()
                        val iv=call.argument<String>("iv") ?: throw IllegalArgumentException()
                        if(value.length>16384 || iv.length>64) throw IllegalArgumentException()
                        authenticate(false,value,iv,result)
                    }
                    "compressPhoto" -> {
                        val bytes=call.argument<ByteArray>("bytes") ?: throw IllegalArgumentException()
                        // Never open filesystem/gallery paths received from Dart.
                        result.success(compress(bytes))
                    }
                    else -> result.notImplemented()
                }
            } catch (_: Exception) {
                result.error("field_operation_failed","Operation unavailable",null)
            }
        }
    }
    private fun store(): KeyStore=KeyStore.getInstance("AndroidKeyStore").apply{load(null)}
    private fun available(): Boolean {
        return Build.VERSION.SDK_INT>=30 &&
            getSystemService(BiometricManager::class.java)?.canAuthenticate(BiometricManager.Authenticators.BIOMETRIC_STRONG)==BiometricManager.BIOMETRIC_SUCCESS
    }
    private fun authenticate(encrypt:Boolean,value:String,iv:String?,result:MethodChannel.Result) {
        if(!available() || Build.VERSION.SDK_INT<30 || promptBusy) {
            result.error("biometric_unavailable","Biometrics unavailable",null);return
        }
        val ks=store()
        if(encrypt) {
            ks.deleteEntry(alias)
            val generator=KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES,"AndroidKeyStore")
            generator.init(KeyGenParameterSpec.Builder(alias,KeyProperties.PURPOSE_ENCRYPT or KeyProperties.PURPOSE_DECRYPT)
                .setBlockModes(KeyProperties.BLOCK_MODE_GCM).setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                .setKeySize(256).setUserAuthenticationRequired(true)
                .setUserAuthenticationParameters(0,KeyProperties.AUTH_BIOMETRIC_STRONG)
                .setInvalidatedByBiometricEnrollment(true).build())
            generator.generateKey()
        }
        val key=ks.getKey(alias,null) as? SecretKey ?: throw IllegalStateException()
        val cipher=Cipher.getInstance("AES/GCM/NoPadding")
        if(encrypt) cipher.init(Cipher.ENCRYPT_MODE,key)
        else cipher.init(Cipher.DECRYPT_MODE,key,GCMParameterSpec(128,Base64.decode(requireNotNull(iv),Base64.NO_WRAP)))
        val cancellation=CancellationSignal()
        signal=cancellation
        promptBusy=true
        var done=false
        fun fail() {
            if(done)return
            done=true;promptBusy=false;signal=null
            if(encrypt)try{store().deleteEntry(alias)}catch(_:Exception){}
            result.error("biometric_cancelled","Biometric authentication not completed",null)
        }
        val prompt=BiometricPrompt.Builder(this)
            .setTitle("INSPECTRA")
            .setSubtitle(if(encrypt)"Protect saved session" else "Unlock saved session")
            .setAllowedAuthenticators(BiometricManager.Authenticators.BIOMETRIC_STRONG)
            .setConfirmationRequired(true)
            .setNegativeButton("Cancel",mainExecutor){_,_->fail()}
            .build()
        try {
            prompt.authenticate(BiometricPrompt.CryptoObject(cipher), cancellation,mainExecutor,object:BiometricPrompt.AuthenticationCallback(){
                override fun onAuthenticationError(errorCode:Int,errString:CharSequence){fail()}
                override fun onAuthenticationSucceeded(auth:BiometricPrompt.AuthenticationResult){
                    if(done)return
                    try{
                        val c=auth.cryptoObject?.cipher ?: throw IllegalStateException()
                        val output=if(encrypt) {
                            val encrypted=c.doFinal(value.toByteArray(Charsets.UTF_8))
                            mapOf("ciphertext" to Base64.encodeToString(encrypted,Base64.NO_WRAP),"iv" to Base64.encodeToString(c.iv,Base64.NO_WRAP))
                        } else {
                            String(c.doFinal(Base64.decode(value,Base64.NO_WRAP)),Charsets.UTF_8)
                        }
                        done=true;promptBusy=false;signal=null;result.success(output)
                    } catch(_:Exception){fail()}
                }
            })
        } catch(_:Exception){fail()}
    }
    private fun compress(bytes:ByteArray): ByteArray {
        if(bytes.size !in 12..5000000)throw IllegalArgumentException()
        val bounds=BitmapFactory.Options().apply{inJustDecodeBounds=true}
        BitmapFactory.decodeByteArray(bytes,0,bytes.size,bounds)
        if(bounds.outWidth<1||bounds.outHeight<1||bounds.outWidth.toLong()*bounds.outHeight>12000000L)throw IllegalArgumentException()
        val source=BitmapFactory.decodeByteArray(bytes,0,bytes.size) ?: throw IllegalArgumentException()
        try {
            for(size in listOf(720,540,400,280,200)){
                val scale=minOf(1.0,size.toDouble()/max(source.width,source.height))
                val scaled=Bitmap.createScaledBitmap(source,max(1,(source.width*scale).roundToInt()),max(1,(source.height*scale).roundToInt()),true)
                try {
                    for(quality in listOf(80,65,50,35)){
                        val out=ByteArrayOutputStream()
                        if(scaled.compress(Bitmap.CompressFormat.JPEG,quality,out)&&out.size() in 12..100000)return out.toByteArray()
                    }
                }finally{if(scaled!==source)scaled.recycle()}
            }
        }finally{source.recycle()}
        throw IllegalArgumentException()
    }
}
