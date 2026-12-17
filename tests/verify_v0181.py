"""Static and modeled SQLite checks only (no PHP/Laravel/Flutter execution)."""
from pathlib import Path
import re,sqlite3,subprocess,sys
root=Path(__file__).resolve().parents[1]
def read(p):return (root/p).read_text(encoding='utf-8')
def keys(p):return dict(re.findall(r"'([a-z_]+)'\s*=>\s*'([^'\n]*)'",read(p)))
en=keys('backend/lang/en/asset-report.php');idn=keys('backend/lang/id/asset-report.php')
assert len(en)>=30 and en.keys()==idn.keys()
for k in en: assert sorted(re.findall(r':([a-z]+)',en[k]))==sorted(re.findall(r':([a-z]+)',idn[k])),k
for folder in ('backend/app','backend/resources/views'):
 for file in (root/folder).rglob('*.php'):
  for k in re.findall(r"__\('asset-report\.([a-z_]+)'",file.read_text(encoding='utf-8')):
   assert k in en,(file,k)
assert "'asset-report'" in read('backend/app/Support/Ui/LocalizationAudit.php')
page=read('backend/app/Filament/Tenant/Pages/OfflineReview.php')
blade=read('backend/resources/views/inspectra/offline-review.blade.php')
assert 'public ?string $selected=null' in page and "compact('rows','selectedReport','report','pending')" in page
assert '$selectedReport->id' in blade and '$selected->' not in blade
svc=read('backend/app/Services/InspectionReports.php')
for term in ['ROW_NUMBER() OVER (PARTITION BY a.id','last_approved.rn', 'OperationsMonitor::approved','OperationsMonitor::latest','asset_category_id','answer_manifest','template_snapshot','->whereNull(\'r.id\')','QUESTIONS_PER_BAND','PublicAssetQr::result']:
 assert term in svc,term
ctrl=read('backend/app/Http/Controllers/InspectionReportController.php')
for term in ['->activate($user,$tenant)','->identity($format)','ReportSnapshot::class','no-store, private','no-referrer','Content-Security-Policy']:
 assert term in ctrl,term
writer=read('backend/app/Services/InspectionTableWriter.php')
for term in ['t="inlineStr"','0x04034b50','0x02014b50','/MediaBox [0 0 842 595]','startxref','wordwrap','htmlspecialchars','MAX_PAGES']:
 assert term in writer,term
assert 'Route::post(\'/app/{tenant}/inspection-report\'' in read('backend/routes/web.php')
# Model the final approved latest-per-asset semantics with tenant/category isolation, independent review and revisions.
c=sqlite3.connect(':memory:')
c.executescript("""
CREATE TABLE assets(tenant TEXT,id TEXT,category TEXT,active INT);
CREATE TABLE submissions(tenant TEXT,asset TEXT,exec TEXT,revision INT,id TEXT,stamp INT,outcome TEXT,decision TEXT,independent INT,final INT);
INSERT INTO assets VALUES ('a','1','APAR',1),('a','2','APAR',1),('a','3','APAR',1),('a','4','APAR',0),('a','5','other',1),('b','1','APAR',1);
INSERT INTO submissions VALUES
 ('a','1','e1',1,'1-old',1,'attention','approve',1,1),
 ('a','1','e2',1,'1-new',2,'attention','approve',1,1),
 ('a','1','e3',1,'1-pending',3,'no_failed',NULL,1,0),
 ('a','2','e4',1,'2-old',1,'attention','return',1,0),
 ('a','2','e4',2,'2-new',4,'no_failed','approve',1,1),
 ('a','3','e5',1,'3-self',4,'no_failed','approve',0,1),
 ('a','4','e6',1,'4-inactive',3,'attention','approve',1,1),
 ('a','5','e7',1,'5-other',3,'attention','approve',1,1),
 ('b','1','e8',1,'foreign',9,'no_failed','approve',1,1);
""")
q="""WITH ranked AS (
 SELECT s.*,ROW_NUMBER() OVER(PARTITION BY s.asset ORDER BY s.stamp DESC,s.id DESC) AS rn
 FROM submissions s JOIN assets a ON a.tenant=s.tenant AND a.id=s.asset
 WHERE s.tenant='a' AND a.category='APAR' AND a.active=1 AND
 s.decision='approve' AND s.independent=1 AND s.final=1
 AND NOT EXISTS(SELECT 1 FROM submissions n WHERE n.tenant=s.tenant AND n.exec=s.exec AND n.revision>s.revision)
) SELECT a.id,COALESCE(r.outcome,'never') FROM assets a LEFT JOIN ranked r ON a.tenant=r.tenant AND a.id=r.asset AND r.rn=1
 WHERE a.tenant='a' AND a.category='APAR' AND a.active=1 ORDER BY a.id"""
assert c.execute(q).fetchall()==[('1','attention'),('2','no_failed'),('3','never')]
c.execute("UPDATE submissions SET final=1,decision='approve' WHERE id='1-pending'")
assert c.execute(q).fetchall()==[('1','no_failed'),('2','no_failed'),('3','never')]
print('Report source contracts, bilingual references, offline selection and modeled SQLite ranking: PASS')
subprocess.run([sys.executable,str(root/'tests/verify_v0180.py')],check=True)
print('Actual PHP/Blade/Laravel/Excel/PDF/MariaDB/Android runtime NOT executed.')
