"""Independent source/contract smoke checks. Not PHP/Flutter compilation or a Laravel migration test.
Optional --baseline is the previously verified v0.15.3 full source archive.
Dependencies: Python 3, PyYAML and Pygments.
"""
import argparse, json, re, sqlite3, subprocess, sys, zipfile
from pathlib import Path
from pygments import lex
from pygments.lexers import PhpLexer, DartLexer, KotlinLexer
from pygments.token import Punctuation, Error
import yaml

root = Path(__file__).resolve().parents[1]
args = argparse.ArgumentParser()
args.add_argument('--baseline', type=Path)
opts = args.parse_args()
allowed_backend = {
    '.env.example', 'app/Console/Commands/AuditMobileApi.php',
    'app/Http/Controllers/Api/InspectionController.php', 'app/Providers/Filament/TenantPanelProvider.php',
    'app/Services/InspectionEvidence.php','app/Services/InspectionHistory.php',
    'app/Services/Saas/StorageQuota.php', 'app/Support/Ui/LocalizationAudit.php',
    'resources/views/inspectra/inspection-result.blade.php','routes/api.php','routes/console.php',
    'tests/Feature/MobileApiTest.php',
}
if opts.baseline:
    with zipfile.ZipFile(opts.baseline) as z:
        paths = [n for n in z.namelist() if not n.endswith('/')]
        assert all((root/n).is_file() for n in paths), 'Prior files missing'
        changed = [n for n in paths if z.read(n) != (root/n).read_bytes()]
        assert {n[len('backend/'):] for n in changed if n.startswith('backend/')} == allowed_backend
        migrations = [n for n in paths if n.startswith('backend/database/migrations/')]
        assert not set(changed).intersection(migrations)
        assert len(list((root/'backend/database/migrations').glob('*.php'))) == len(migrations)+1
        test = 'backend/tests/Feature/MobileApiTest.php'
        old = set(re.findall(rb'function (test_\w+)\(',z.read(test)))
        new = set(re.findall(rb'function (test_\w+)\(', (root/test).read_bytes()))
        assert old <= new and len(new-old)==8
        print(f'Baseline: {len(paths)} prior files preserved; {len(paths)-len(changed)} unchanged byte-for-byte; {len(migrations)} prior migrations unchanged; 8 new backend test methods.')
        checkpaths = set(changed) | {str(p.relative_to(root)) for p in root.rglob('*') if p.is_file() and str(p.relative_to(root)) not in paths}
else:
    checkpaths = {str(p.relative_to(root)) for p in (root/'backend/app/Services/Field').glob('*.php')}
    checkpaths |= {str(p.relative_to(root)) for p in (root/'mobile/lib').glob('*.dart')}
lexers={'.php':PhpLexer,'.dart':DartLexer,'.kt':KotlinLexer}
count=0
for name in sorted(checkpaths):
    p=root/name
    if p.suffix not in lexers or p.name.endswith('.blade.php'):continue
    stack=[]
    lexer=lexers[p.suffix]()
    for token,value in lex(p.read_text(),lexer):
        assert token not in Error,(name,'lexer error',value)
        if token in Punctuation:
            for c in value:
                if c in '([{':stack.append(c)
                elif c in ')]}':
                    assert stack and stack.pop()=={')':'(',']':'[','}':'{'}[c],(name,c)
    assert not stack,(name,stack)
    count+=1
print(f'Lexical delimiter check: {count} changed/new PHP, Dart and Kotlin files.')
subprocess.run([sys.executable,str(root/'mobile/tool/verify_source.py')],check=True)
env=yaml.safe_load((root/'mobile/pubspec.yaml').read_text())
assert env['version']=='0.16.0+160'
assert 'firebase_messaging' in env['dependencies'] and 'firebase_core' in env['dependencies']
api=json.loads((root/'docs/api/v1.openapi.json').read_text())
routes=(root/'backend/routes/api.php').read_text()
controller=(root/'backend/app/Http/Controllers/Api/FieldController.php').read_text()
actions=re.findall(r"FieldController::class,'(\w+)'",routes)
assert len(actions)==10 and all(re.search(r'public function '+a+r'\(',controller) for a in actions),actions
keys=lambda ln:set(re.findall(r"'([a-z_]+)'\s*=>",(root/f'backend/lang/{ln}/field.php').read_text()))
assert keys('en')==keys('id') and keys('en')
assert len(re.findall(r'\btest(?:Widgets)?\(', (root/'mobile/test/field_operations_test.dart').read_text()))==5
print(f'Configuration/OpenAPI JSON parsed, {len(actions)} field route handlers found, {len(keys("en"))} matching localization keys, 5 Flutter test cases prepared.')

# Rehearse the new composite FK and unique-index contract using SQLite. Schema
# intentionally contains only the relevant columns, not actual migrations.
db=sqlite3.connect(':memory:')
db.executescript("""
PRAGMA foreign_keys=ON;
CREATE TABLE tenants(id TEXT PRIMARY KEY);
CREATE TABLE assets(id TEXT PRIMARY KEY,tenant_id TEXT NOT NULL REFERENCES tenants(id), UNIQUE(tenant_id,id));
CREATE TABLE safety_patrols(id TEXT PRIMARY KEY,tenant_id TEXT NOT NULL REFERENCES tenants(id),UNIQUE(tenant_id,id));
CREATE TABLE safety_patrol_checks(
 id TEXT PRIMARY KEY,tenant_id TEXT NOT NULL REFERENCES tenants(id),patrol_id TEXT NOT NULL,asset_id TEXT NOT NULL,
 position INTEGER NOT NULL,source_hash TEXT,photo_hash TEXT,photo_bytes INTEGER NOT NULL DEFAULT 0,
 photo_original_bytes INTEGER NOT NULL DEFAULT 0,photo_data TEXT,
 FOREIGN KEY(tenant_id,patrol_id) REFERENCES safety_patrols(tenant_id,id),
 FOREIGN KEY(tenant_id,asset_id) REFERENCES assets(tenant_id,id),
 UNIQUE(patrol_id,position),UNIQUE(tenant_id,source_hash));
CREATE TABLE mobile_push_deliveries(notification_id TEXT,token_id TEXT,UNIQUE(notification_id,token_id));
INSERT INTO tenants VALUES('A'),('B');
INSERT INTO assets VALUES('a','A'),('b','B');
INSERT INTO safety_patrols VALUES('p','A'),('q','B'),('r','A');
INSERT INTO safety_patrol_checks VALUES('1','A','p','a',0,'source','hash',123,123,'base64');
""")
def rejects(sql):
    try:db.execute(sql)
    except sqlite3.IntegrityError:return
    raise AssertionError('Expected integrity rejection: '+sql)
rejects("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position) VALUES('2','B','p','b',1)")
rejects("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position) VALUES('2','A','p','b',1)")
rejects("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position) VALUES('2','A','p','a',0)")
rejects("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position,source_hash) VALUES('2','A','r','a',0,'source')")
db.execute("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position,source_hash) VALUES('2','B','q','b',0,'source')")
db.execute("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position) VALUES('3','A','p','a',1),('4','A','p','a',2)")
db.execute("UPDATE safety_patrol_checks SET photo_data=NULL,photo_bytes=0 WHERE id='1'")
assert db.execute("SELECT photo_bytes,photo_original_bytes,photo_hash,source_hash,photo_data FROM safety_patrol_checks WHERE id='1'").fetchone()==(0,123,'hash','source',None)
rejects("INSERT INTO safety_patrol_checks(id,tenant_id,patrol_id,asset_id,position,source_hash) VALUES('5','A','r','a',0,'source')")
db.execute("INSERT INTO mobile_push_deliveries VALUES('n','token')")
rejects("INSERT INTO mobile_push_deliveries VALUES('n','token')")
print('SQLite modeled contract: cross-tenant FKs, duplicate checkpoint/photo, null photo, retained hash, cross-tenant hash independence and push deduplication checks passed.')
print('LIMIT: Laravel migrations, Laravel tests, Flutter compiler/tests, MariaDB and real Firebase/device delivery not executed.')
