param([Parameter(Mandatory=$true)][string]$GoogleServicesJson)
$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest
$root = Split-Path -Parent $PSScriptRoot
$android = Join-Path $root "android"
$settings = Join-Path $android "settings.gradle.kts"
$appGradle = Join-Path $android "app/build.gradle.kts"
if (!(Test-Path $settings) -or !(Test-Path $appGradle)) { throw "Existing Kotlin Android project required. Generate platform first if absent." }
$source = Get-Content -Raw -LiteralPath $GoogleServicesJson | ConvertFrom-Json
$packages = @($source.client | ForEach-Object { $_.client_info.android_client_info.package_name })
if ($packages -notcontains "id.inspectra.inspectra_mobile") { throw "google-services.json must contain id.inspectra.inspectra_mobile. If you use a different applicationId, configure it manually." }
if (!$source.project_info.project_id) { throw "Invalid Firebase Android client configuration." }
$s = [IO.File]::ReadAllText($settings)
$a = [IO.File]::ReadAllText($appGradle)
if (!$s.Contains('id("com.google.gms.google-services")')) {
    if (!$s.Contains('id("com.android.application")')) { throw "Unknown settings.gradle.kts template. Configure plugin manually." }
    $s = $s.Replace('id("com.android.application")', 'id("com.google.gms.google-services") version "4.4.4" apply false' + [Environment]::NewLine + '    id("com.android.application")')
}
if (!$a.Contains('id("com.google.gms.google-services")')) {
    if (!$a.Contains('id("com.android.application")')) { throw "Unknown app Gradle template. Configure plugin manually." }
    $a = $a.Replace('id("com.android.application")', 'id("com.android.application")' + [Environment]::NewLine + '    id("com.google.gms.google-services")')
}
[IO.File]::WriteAllText($settings,$s)
[IO.File]::WriteAllText($appGradle,$a)
$destination = Join-Path $android "app/google-services.json"
if ([IO.Path]::GetFullPath($GoogleServicesJson) -ne [IO.Path]::GetFullPath($destination)) { Copy-Item -LiteralPath $GoogleServicesJson -Destination $destination -Force }
Write-Host "Firebase Android client configured. Service-account credentials belong ONLY on the Laravel server."
