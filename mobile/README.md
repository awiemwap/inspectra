# v0.18.0 candidate — simplified inspection client
Anomali replaces obsolete Findings/Work Orders. Supervisor/Owner/Admin record repair or assign normal reinspection online subject to plan and role; original result preserved, independent formal approval remains web. Inspector uses existing task/APAR workflow. Server must be upgraded/migrated before new APK. Keep generated Android, Google Services, signing, server setting and unsynced offline queue. Existing Flutter dependencies unchanged. See ../docs/releases/v0.18.0.md and ../docs/api/v1.md.

---

# v0.17.1 — Development accepted

See ../docs/CHECKPOINT.md and ../docs/releases/v0.17.1.md. Owner reports backend tests pass after test-only hotfix; expected 696. Mobile source 0.17.1+171 unchanged. Keep generated android/, Firebase Gradle config, pubspec.lock, signing and pending offline data. Do not bootstrap, reinstall or build solely for docs. Device and signed release UAT remain launch gates. Online asset history excludes evidence-only offline reports.

---

# Historical reference — earlier snapshots; superseded where conflicting

# v0.17.1 candidate

See ../docs/releases/v0.17.1.md for authenticated QR asset details, expiry-date configuration and annual history. Keep local Android Gradle/Firebase/signing and offline queue. No new dependencies.

---

# v0.17.0 candidate

See ../docs/releases/v0.17.0.md for offline capture, restricted recovery, FCM diagnostic/test, marquee configuration, runtime tests and upgrade signing guidance. Keep generated android/ and credentials. Existing online workflow stays strict; offline evidence requires Owner/Supervisor review and does not complete official tasks.

---
## Current checkpoint — v0.15.2 Android APAR & editable HTTPS server candidate (14 December 2026 WIB)

Product Owner confirmed previous production login/QR fixed, requests APAR menu, editable server and GitHub backup commands. Concrete additive API route asset-types and optional assigned task type/asset filters before pagination; no migrations or new dependencies; scope and existing execution/checklist/QR/GPS/evidence/review unchanged. Inspector quick-access corporate APAR screen with explicitly chosen tenant types (1–25, stored per origin/tenant/user), status and QR lookup of assigned tasks, no guesses or ad hoc task creation. Runtime HTTPS domain editor on login/recovery (logout from profile), separate persisted preference, no credentials in probe, explicit confirmation and clear old local session before new origin, new login required. Same-host loopback trusted proxy fix included as prior guidance; retain actual verified deployment config. Five new backend tests and ten Flutter tests (34 prepared total), static structural/manifest verification only, SDK/PHP/physical device unavailable. Full source ZIP; backend overlay required; no built APK, Git push or verified PASS claim. See docs/releases/v0.15.2.md for backup-first commands, upgrade/deploy, 20 focused UAT, rollback. Next v0.16 after actual acceptance. Earlier checkpoints below historical and superseded where conflicting.

---

## Current checkpoint — v0.15.1 Production HTTPS & Corporate Mobile UI candidate (14 December 2026 WIB)

Product Owner reports mobile v0.15.0 login failed, live domain https://inspect.patroliqr.id, and supplied corporate blue UX reference. Browser anonymous GET https://inspect.patroliqr.id/api/v1/me reached JSON unauthenticated (no credentials or actual authenticated login). Prior default emulator host replaced with exact HTTPS production API, still no redirects/certificate bypass, debug private HTTP only if explicitly allowed. Anonymous connection probe only accepts expected 401 unauthenticated; targeted ID/EN safe allowlisted login diagnostics including entitlement and HTTPS/proxy rejection, mandatory /me binding, best-effort revoke issued token after failure, no unverified token persisted. Original INSPECTRA navy/royal Material 3 design: login, real home quick actions, loaded task summary (not total/safety metrics), record search loaded rows only, details, checklist answer progress + sticky draft/submit, camera and profile/devices. No logo of third-party company, fake state/photos, offline, dependency change or backend/migration changes. Prepared 14 prior + 8 client + 2 widget tests = 24 total, 18 focused UAT plus prior regression; SDK/Flutter runtime/actual device unavailable, no APK or PASS claim. Full source ZIP; existing deployed backend unchanged. See docs/releases/v0.15.1.md, mobile/README.md and old API docs for secure config, API entitlement, install, compile, tests, commit. Next v0.16 after mobile acceptance. Earlier checkpoints below superseded where conflicting.

---

# INSPECTRA Mobile — v0.15.0 candidate

Android-first Flutter online inspection client. The Laravel/Filament backend from v0.14.3 is unchanged. Full Dart source, native manifest/activity/icon overrides, platform bootstrap, client tests, and static verifier are provided. SDK-generated Android Gradle wrapper/project, dependency cache, pubspec.lock and signed APK are **not** generated in this restricted environment; bootstrap using the installed Flutter SDK before building. First successful dependency resolution must commit pubspec.lock and generated reviewable platform sources.

See ../docs/releases/v0.15.0.md for installation, backend configuration, UAT, signing, regression and rollback. Read ../docs/api/v1.md for the authoritative API contract. Android API 24+ (actual SDK/plugin requirements resolved locally). Flutter stable >=3.38, Dart >=3.10; use current stable with compatible Android SDK/Gradle and JDK configured in flutter doctor. Only Android is in scope; do not build web/iOS from this candidate.

## Files

- lib/api.dart — same-origin strict transport, no redirects, explicit private debug HTTP, exact mutation replay.
- lib/session.dart — secure storage session bound to origin/tenant/user; /me verification, revoke.
- lib/main.dart & home.dart — Material 3 bilingual UI, tasks, assets, findings, profile, work orders, devices.
- lib/checklist.dart — server-pinned questions, scalar draft, evidence, revision and submit.
- lib/field_tools.dart — camera QR, actual foreground GPS, camera-only evidence and local signature canvas.
- lib/l10n.dart — app labels in Indonesian/English and safe error messages.
- android-source — native configuration over SDK scaffold, release cleartext denied, backup disabled, release screenshot flag.
- tool/bootstrap_android.ps1 and .sh — safe one-time scaffold; never overwrite existing android/ or Dart source.
- test/api_test.dart — 14 client tests (prepared, not run here).
- tool/verify_source.py — structural sanity, not compiler.

## Quick start Windows
From C:/Projects/inspectra/mobile in Git Bash:

```bash
flutter doctor -v
flutter doctor --android-licenses
powershell.exe -NoProfile -ExecutionPolicy Bypass -File tool/bootstrap_android.ps1
flutter pub get
dart format lib test
flutter analyze
flutter test
flutter devices
```

Use a **disposable mapped tenant**, active Inspector, assigned task, real QR and matching configured geofence. For Android emulator: backend APP_URL=http://10.0.2.2:8000, allow explicit debug private HTTP only. For physical device use actual LAN IP of development laptop, same network, only isolated trusted network with disposable credentials. Prefer HTTPS staging for real data. Do not expose artisan serve or HTTP credentials publicly.

```bash
flutter run --debug --dart-define=INSPECTRA_API_BASE=http://10.0.2.2:8000/api/v1 --dart-define=INSPECTRA_ALLOW_DEV_HTTP=true
```

Debug APK (disposable UAT):
```bash
flutter build apk --debug --dart-define=INSPECTRA_API_BASE=http://10.0.2.2:8000/api/v1 --dart-define=INSPECTRA_ALLOW_DEV_HTTP=true
```

For LAN, replace 10.0.2.2 with actual laptop IP and match APP_URL. For staging HTTPS no dev HTTP define. APK is generated locally at build/app/outputs/flutter-apk/app-debug.apk. Public production release requires owner-approved package ID, signing keys, security review and actual device UAT. No debug signing fallback for production scaffold. Sign using official Flutter deployment guidance; keep keystore and key.properties out of Git. Historical v0.15.0: compile-time-only server. v0.15.2 adds persisted HTTPS runtime settings through Login > Server settings (see current checkpoint); scanned QR remains data, never a navigation/auth redirect.

No offline store/sync. Unsaved answers and uncertain operation tickets live in memory; after process death check server task state and resume with fresh QR/GPS before writing. No user passwords/logging of bearer or evidence. Local camera result is discarded after processing and on recovery; the OS may temporarily hold camera data. No background GPS or gallery imports. Android permissions are only network, foreground location and camera.

## v0.16.0 field extension
See ../docs/releases/v0.16.0.md for the upgrade, native overlay script, Firebase configuration and UAT. Copy new mobile source; preserve generated Android project and signing. Run tool/upgrade_android_field.ps1 for existing uncustomized native project (or merge manually); bootstrap only if absent. Flutter SDK/deps and physical device must be tested locally. Optional FCM config via tool/configure_firebase.ps1 and your own google-services.json, no service key in APK. New server version required for field features and 100 KB photo cap. Strong biometric encrypted session is opt-in on Android 11+ (API 30), does not store original password; logout removes/revokes it. Native camera compressor and server authoritative stamp apply to new Android photo only. Retention controlled at Owner web page, package storage enforced server-side.
