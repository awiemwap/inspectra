"""Static structural checks only; not a Dart compiler or Android device test."""
from pathlib import Path
import re
import xml.etree.ElementTree as ET

ROOT = Path(__file__).resolve().parent.parent
A = '{http://schemas.android.com/apk/res/android}'
manifest = ET.parse(ROOT/'android-source/app/src/main/AndroidManifest.xml').getroot()
permissions = {p.attrib[A+'name'] for p in manifest.findall('uses-permission')}
assert permissions == {'android.permission.INTERNET','android.permission.CAMERA',
                       'android.permission.ACCESS_FINE_LOCATION','android.permission.ACCESS_COARSE_LOCATION',
                       'android.permission.USE_BIOMETRIC','android.permission.POST_NOTIFICATIONS'}
app = manifest.find('application')
assert app.attrib[A+'usesCleartextTraffic']=='false'
assert app.attrib[A+'allowBackup']=='false'
assert len(manifest.findall('application/activity'))==1
for file in (ROOT/'android-source').rglob('*.xml'):
    ET.parse(file)
api = (ROOT/'lib/api.dart').read_text()
assert 'followRedirects = false' in api
assert 'kDebugMode && const bool.fromEnvironment' in api
assert 'requestToken' in api
assert "const productionApiBase = 'https://inspect.patroliqr.id/api/v1';" in api
assert 'defaultValue: productionApiBase' in api
assert "request('GET','/me',authenticated:false)" in api
assert "e.status==401 && e.code=='unauthenticated'" in api
assert 'Random.secure()' in api
assert 'encoded = jsonEncode' in api
session = (ROOT/'lib/session.dart').read_text()
assert 'FlutterSecureStorage' in session
assert 'session_verification_failed' in session
assert 'invalidateOnUnauthorized:false' in session
assert "await api.data('POST','/auth/logout'" in session
assert "record['base'] != api.base.toString()" in session
assert "'tenant':expected,'user':" in session
assert "await api.data('POST',all?" in session
checklist = (ROOT/'lib/checklist.dart').read_text()
assert "'revision':revision,'answers':scalarAnswers" in checklist
assert "'revision':revision,'image':image" in checklist
assert 'api.mutate(op)' in checklist
assert "await openExecution" in checklist
assert "'pass_fail_na','boolean','number','text','textarea','date','single_select','multiple_select','severity','photo','signature'" in checklist
tools = (ROOT/'lib/field_tools.dart').read_text()
assert 'getCurrentPosition' in tools and 'p.timestamp.toUtc()' in tools and 'p.isMocked' in tools
assert 'ImageSource.camera' in tools and 'ImageSource.gallery' not in tools
assert 'compressPhoto' in tools and '100000' in tools

settings = (ROOT/'lib/server_settings.dart').read_text()
assert "u.scheme!='https'" in settings and "u.authority.contains('@')" in settings
assert 'await api.probe()' in settings and 'api.close()' in settings
assert 'base!=verified' in settings
main = (ROOT/'lib/main.dart').read_text()
assert "SecureVault(key:'inspectra.mobile.server.v1')" in main
assert main.index('await old.clear()') < main.index('await servers.save(base)')
assert 'session=bind(base)' in main
apar = (ROOT/'lib/apar.dart').read_text()
assert "'asset_type_ids':selected.join(',')" in apar
assert "!types.contains(id(asset['asset_type_id']))" in apar
assert 'TaskPage(session:widget.session,taskId:' in apar
assert 'AparTypePreference.forSession' in apar

def check_balanced_dart(source, filename):
    # Lexical balancing including interpolation, comments and raw strings; no semantic claim.
    n=len(source)
    pairs={')':'(',']':'[','}':'{'}
    def scan_code(i, interpolation=False):
        stack=[]
        while i<n:
            if source.startswith('//',i):
                j=source.find('\n',i)
                i=n if j<0 else j+1
                continue
            if source.startswith('/*',i):
                depth=1; i+=2
                while i<n and depth:
                    if source.startswith('/*',i):depth+=1;i+=2
                    elif source.startswith('*/',i):depth-=1;i+=2
                    else:i+=1
                assert depth==0,(filename,'comment')
                continue
            c=source[i]
            if c in ('"',"'") or (c=='r' and i+1<n and source[i+1] in ('"',"'")):
                raw=c=='r'
                if raw:i+=1
                quote=source[i]
                delim=quote*3 if source.startswith(quote*3,i) else quote
                i+=len(delim)
                while i<n and not source.startswith(delim,i):
                    if not raw and source[i]=='\\':i+=2
                    elif not raw and source.startswith('${',i):i=scan_code(i+2,True)
                    else:i+=1
                assert i<n,(filename,'unterminated string')
                i+=len(delim);continue
            if c in '([{':stack.append((c,i))
            elif c in ')]}':
                if interpolation and c=='}' and not stack:return i+1
                assert stack and stack[-1][0]==pairs[c],(filename,source.count('\n',0,i)+1,c,stack[-3:])
                stack.pop()
            i+=1
        assert not stack and not interpolation,(filename,stack)
        return i
    scan_code(0)

dart=list((ROOT/'lib').glob('*.dart'))+list((ROOT/'test').glob('*.dart'))
for p in dart:
    check_balanced_dart(p.read_text(),p.name)
print(f'Static structural checks passed for {len(dart)} Dart files, permission XML and API client invariants.')
print('Dart/Flutter analyzer, flutter test, Gradle and physical-device tests NOT run.')
