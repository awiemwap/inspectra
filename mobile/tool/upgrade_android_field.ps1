$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
$root = Split-Path -Parent $PSScriptRoot
$android = Join-Path $root "android"
if (!(Test-Path $android)) { throw "No generated android directory. Run bootstrap_android.ps1 instead." }
$activityRel = "app/src/main/kotlin/id/inspectra/inspectra_mobile/MainActivity.kt"
$manifestRel = "app/src/main/AndroidManifest.xml"
$activity = Join-Path $android $activityRel
$manifest = Join-Path $android $manifestRel
if (!(Test-Path $activity) -or !(Test-Path $manifest)) { throw "Unexpected app package; review native overlay manually." }
$old = [IO.File]::ReadAllText($activity)
if ($old.Contains('id.inspectra/field')) { Write-Host "Field native bridge already present; review changes manually."; exit 0 }
$expected = @'
package id.inspectra.inspectra_mobile

import android.os.Bundle
import android.view.WindowManager
import io.flutter.embedding.android.FlutterActivity

class MainActivity: FlutterActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // Avoid screenshots/recents previews of private inspection records in release.
        if ((applicationInfo.flags and android.content.pm.ApplicationInfo.FLAG_DEBUGGABLE) == 0) {
            window.addFlags(WindowManager.LayoutParams.FLAG_SECURE)
        }
    }
}
'@
if (($old -replace "`r", "").Trim() -cne ($expected -replace "`r", "").Trim()) { throw "Customized MainActivity detected. Merge Android bridge manually to preserve existing code." }
$m = [IO.File]::ReadAllText($manifest)
if (!$m.Contains('android.permission.CAMERA') -or !$m.Contains('android:name="flutterEmbedding" android:value="2"')) { throw "Customized manifest detected. Merge permissions and FCM metadata manually." }
$backup = Join-Path ([IO.Path]::GetTempPath()) ("inspectra-android-" + [guid]::NewGuid().ToString("N"))
[IO.Directory]::CreateDirectory($backup) | Out-Null
Copy-Item -LiteralPath $activity -Destination (Join-Path $backup "MainActivity.kt")
Copy-Item -LiteralPath $manifest -Destination (Join-Path $backup "AndroidManifest.xml")
foreach($permission in @('android.permission.USE_BIOMETRIC','android.permission.POST_NOTIFICATIONS')) {
    if (!$m.Contains($permission)) { $m=$m.Replace('<uses-permission android:name="android.permission.CAMERA" />','<uses-permission android:name="android.permission.CAMERA" />'+[Environment]::NewLine+'    <uses-permission android:name="'+$permission+'" />') }
}
foreach($key in @('firebase_messaging_auto_init_enabled','firebase_analytics_collection_enabled')) {
    if (!$m.Contains($key)) {$m=$m.Replace('<meta-data android:name="flutterEmbedding" android:value="2" />','<meta-data android:name="flutterEmbedding" android:value="2" />'+[Environment]::NewLine+'        <meta-data android:name="'+$key+'" android:value="false" />')}
}
Copy-Item -LiteralPath (Join-Path (Join-Path $root "android-source") $activityRel) -Destination $activity -Force
[IO.File]::WriteAllText($manifest,$m)
Write-Host "Native field bridge merged. Backup: $backup"
