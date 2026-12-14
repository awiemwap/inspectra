$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
$root = Split-Path -Parent $PSScriptRoot
$android = Join-Path $root "android"
if (Test-Path $android) { throw "android already exists. This script never overwrites an existing platform project. Review android-source and apply changes manually." }
if (!(Get-Command flutter -ErrorAction SilentlyContinue)) { throw "Install Flutter stable and add flutter/bin to PATH first." }
$tmp = Join-Path ([System.IO.Path]::GetTempPath()) ("inspectra-bootstrap-" + [guid]::NewGuid().ToString("N"))
try {
    & flutter create --platforms=android --org id.inspectra --project-name inspectra_mobile --no-pub $tmp
    if ($LASTEXITCODE -ne 0) { throw "flutter create failed" }
    $generated = Join-Path $tmp "android"
    $gradle = Join-Path $generated "app/build.gradle.kts"
    if (!(Test-Path $gradle)) { throw "Expected current Flutter stable Kotlin Gradle template; use Flutter >=3.38." }
    $source = [IO.File]::ReadAllText($gradle)
    if (!$source.Contains("minSdk = flutter.minSdkVersion")) { throw "Unexpected Gradle template, inspect minimum SDK manually." }
    $source = $source.Replace("minSdk = flutter.minSdkVersion", "minSdk = maxOf(flutter.minSdkVersion, 24)")
    # UAT debug only. Release APK requires intentional signing setup (no default debug release signing).
    if (!$source.Contains('signingConfig = signingConfigs.getByName("debug")')) { throw "Unexpected release signing template; review manually." }
    $source = $source.Replace('signingConfig = signingConfigs.getByName("debug")', '// Configure owner-controlled production signing before distributing release builds.')
    [IO.File]::WriteAllText($gradle, $source)
    $overlay = Join-Path $root "android-source"
    Get-ChildItem -Path $overlay -File -Recurse | ForEach-Object {
        $relative = $_.FullName.Substring($overlay.Length).TrimStart([char[]]@('\','/'))
        $destination = Join-Path $generated $relative
        [IO.Directory]::CreateDirectory((Split-Path -Parent $destination)) | Out-Null
        Copy-Item -LiteralPath $_.FullName -Destination $destination -Force
    }
    $properties = Join-Path $generated "local.properties"
    if (Test-Path $properties) { Remove-Item -LiteralPath $properties }
    Copy-Item -Path $generated -Destination $android -Recurse
    # Copy SDK-generated metadata only if absent. Never overwrite lib, tests or pubspec.
    $metadata = Join-Path $root ".metadata"
    if (!(Test-Path $metadata)) { Copy-Item -LiteralPath (Join-Path $tmp ".metadata") -Destination $metadata }
    Write-Host "Android platform generated. Run flutter pub get, flutter analyze, flutter test and flutter run."
} finally {
    if (Test-Path $tmp) { Remove-Item -LiteralPath $tmp -Recurse -Force }
}
