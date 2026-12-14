#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
[[ ! -e android ]] || { echo "Android project already exists; not overwriting"; exit 1; }
command -v flutter >/dev/null
tmp="$(mktemp -d)"
trap 'rm -rf -- "$tmp"' EXIT
flutter create --platforms=android --org id.inspectra --project-name inspectra_mobile --no-pub "$tmp"
python3 - "$tmp" <<'PY'
from pathlib import Path
import shutil, sys
root=Path(sys.argv[1])
android=root/'android'
gradle=android/'app/build.gradle.kts'
s=gradle.read_text()
assert 'minSdk = flutter.minSdkVersion' in s,'Unexpected Gradle template'
assert 'signingConfig = signingConfigs.getByName("debug")' in s,'Unexpected signing template'
s=s.replace('minSdk = flutter.minSdkVersion','minSdk = maxOf(flutter.minSdkVersion, 24)')
s=s.replace('signingConfig = signingConfigs.getByName("debug")','// Configure owner-controlled production signing before distributing release builds.')
gradle.write_text(s)
shutil.copytree('android-source',android,dirs_exist_ok=True)
(android/'local.properties').unlink(missing_ok=True)
shutil.copytree(android,'android')
if not Path('.metadata').exists(): shutil.copy2(root/'.metadata','.metadata')
PY
echo "Android platform generated. Run flutter pub get, flutter analyze, flutter test and flutter run."
