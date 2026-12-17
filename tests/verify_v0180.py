"""Static/rehearsal checks, NOT PHP/Flutter runtime or actual Laravel migration execution."""
from pathlib import Path
import re,json,sqlite3,subprocess,sys
root=Path(__file__).resolve().parents[1]
def read(p):return (root/p).read_text(encoding='utf-8')
# Locale parity and every literal new reference.
keys={}
for lang in ('en','id'):
    keys[lang]=set(re.findall(r"'([a-z_]+)'\s*=>",read(f'backend/lang/{lang}/followup.php')))
assert keys['en']==keys['id'] and len(keys['en'])>=25
for file in (root/'backend/app').rglob('*.php'):
    if 'followup.' in file.read_text(encoding='utf-8'):
        for k in re.findall(r"__\('followup\.([a-z_]+)'\)",file.read_text(encoding='utf-8')):
            assert k in keys['en'], (file,k)
for k in re.findall(r"__\('followup\.([a-z_]+)'\)",read('backend/resources/views/inspectra/subscription-plans.blade.php')):
    assert k in keys['en']
assert "'followup'" in read('backend/app/Support/Ui/LocalizationAudit.php')
service=read('backend/app/Services/InspectionFollowUp.php')
for marker in ["->where('r.decision','approve')","whereColumn('r.reviewer_id','!=','s.inspector_id')","InspectionTaskAssignment::class","->lockForUpdate()","$value!=='pass'","$result['value']!==null","$result['finding']","CommercialGate::class","'reinspection'"]:
    assert marker in service,marker
assert "->afterApproval($taskId,$submissionId)" in read('backend/app/Services/InspectionSubmission.php')
assert "app()->environment('testing')" in read('backend/app/Services/LegacyInspectionModules.php')
assert "LegacyInspectionModules::available()" in read('backend/app/Services/Notifications/ReminderInbox.php')
assert "LegacyInspectionModules::guard()" in read('backend/app/Http/Controllers/ReportDownloadController.php')
assert "LegacyInspectionModules::guard()" in read('backend/app/Filament/Tenant/Resources/CorrectiveFindingResource.php')
assert read('backend/app/Http/Controllers/Api/InspectionController.php').count("LegacyInspectionModules::guard()")==4
assert 'followup.repair' in read('backend/app/Console/Commands/AuditMobileApi.php')
assert 'followup.reinspect' in read('backend/app/Console/Commands/AuditMobileApi.php')
for endpoint in ('/follow-ups','/follow-ups/inspectors','/follow-ups/{finding}','/follow-ups/{finding}/repair','/follow-ups/{finding}/reinspect'):
    assert endpoint in read('backend/routes/api.php')
    assert '/tenants/{tenant}'+endpoint in json.loads(read('docs/api/v1.openapi.json'))['paths']
assert "work-orders" not in read('mobile/lib/home.dart')
assert "follow-ups" in read('mobile/lib/follow_up.dart')
assert '0.18.0+180' in read('mobile/pubspec.yaml')
# Model equivalent constraints rehearsal only; does not execute Schema Builder.
c=sqlite3.connect(':memory:');c.execute('PRAGMA foreign_keys=ON')
c.executescript("""
CREATE TABLE finding(tenant TEXT,id TEXT,status TEXT,PRIMARY KEY(tenant,id));
CREATE TABLE submission(tenant TEXT,id TEXT,PRIMARY KEY(tenant,id));
CREATE TABLE task(tenant TEXT,id TEXT,PRIMARY KEY(tenant,id));
CREATE TABLE repair(tenant TEXT,finding TEXT,method TEXT,recheck TEXT NULL,
  UNIQUE(tenant,finding),FOREIGN KEY(tenant,finding) REFERENCES finding(tenant,id),
  FOREIGN KEY(tenant,recheck) REFERENCES submission(tenant,id));
CREATE TABLE recheck(tenant TEXT,original TEXT,task TEXT,UNIQUE(tenant,task),
  FOREIGN KEY(tenant,original) REFERENCES submission(tenant,id),
  FOREIGN KEY(tenant,task) REFERENCES task(tenant,id));
INSERT INTO finding VALUES('a','f','open'),('a','f2','open'),('b','f','open');
INSERT INTO submission VALUES('a','s'),('b','other');
INSERT INTO task VALUES('a','t'),('b','outside');
INSERT INTO repair VALUES('a','f','manual',NULL);
INSERT INTO recheck VALUES('a','s','t');
""")
for sql in ("INSERT INTO repair VALUES('a','f','manual',NULL)",
            "INSERT INTO repair VALUES('a','f2','reinspection','other')",
            "INSERT INTO recheck VALUES('a','s','outside')",
            "INSERT INTO recheck VALUES('a','s','t')"):
    try:c.execute(sql)
    except sqlite3.IntegrityError:pass
    else:raise AssertionError(sql)
print('Follow-up source contracts, locale parity, API docs and modeled SQLite uniqueness/tenant-FK constraints: PASS')
subprocess.run([sys.executable,str(root/'mobile/tool/verify_source.py')],check=True)
print('Actual Laravel migration, PHP lint, feature tests, Flutter analyzer/tests, MariaDB concurrency and Android device UAT NOT run.')
