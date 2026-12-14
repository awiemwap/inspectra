"""Independent source/contract smoke checks; not a PHP or Laravel runtime test."""
import argparse, re, sqlite3, subprocess, zipfile
from pathlib import Path
from pygments import lex
from pygments.lexers import PhpLexer
from pygments.token import Punctuation, Error
root=Path(__file__).resolve().parents[1]
p=argparse.ArgumentParser();p.add_argument('--baseline',type=Path,required=True);args=p.parse_args()
with zipfile.ZipFile(args.baseline) as z:
    names=[n for n in z.namelist() if not n.endswith('/')]
    assert all((root/n).is_file() for n in names)
    changed=[n for n in names if z.read(n)!=(root/n).read_bytes()]
    governed={n for n in names if n.startswith('mobile/') or n.startswith('backend/database/migrations/') or n in ['backend/composer.json','backend/composer.lock','backend/package.json','backend/package-lock.json']}
    assert not governed.intersection(changed)
    old_backend={
        'backend/app/Filament/Tenant/Resources/AssetResource.php',
        'backend/app/Providers/Filament/TenantPanelProvider.php',
        'backend/app/Support/Ui/LocalizationAudit.php',
        'backend/routes/api.php',
        'backend/tests/Feature/MobileApiTest.php',
        'backend/tests/Feature/PublicAssetQrTest.php',
    }
    assert {n for n in changed if n.startswith('backend/')}==old_backend,changed
    test_count=0
    for n in ['backend/tests/Feature/MobileApiTest.php','backend/tests/Feature/PublicAssetQrTest.php']:
        before=set(re.findall(rb'function (test_\w+)\(',z.read(n)))
        after=set(re.findall(rb'function (test_\w+)\(',(root/n).read_bytes()))
        assert before<=after;test_count+=len(after-before)
    assert test_count==7,test_count
    print(f'Baseline: all {len(names)} previous files retained; {len(names)-len(changed)} unchanged. All mobile files, {sum(n.startswith("backend/database/migrations/") for n in names)} migrations and dependency manifests unchanged; 7 new test methods.')
    paths=set(changed)|{str(x.relative_to(root)) for x in (root/'backend').rglob('*') if x.is_file() and str(x.relative_to(root)) not in names}
count=0
for name in sorted(paths):
    f=root/name
    if f.suffix!='.php' or name.endswith('.blade.php'):continue
    stack=[]
    for token,value in lex(f.read_text(),PhpLexer()):
        assert token not in Error,(name,value)
        if token in Punctuation:
            for c in value:
                if c in '([{':stack.append(c)
                elif c in ')]}':assert stack and stack.pop()=={')':'(',']':'[','}':'{'}[c],(name,c)
    assert not stack,(name,stack)
    count+=1
print(f'PHP lexical checks: {count} changed/new non-Blade sources (not PHP compiler).')
# Verify translation parity, references and Blade directive balance in new views.
data={}
for lang in ['id','en']:
    entries=dict(re.findall(r"'([a-z_]+)'\s*=>\s*'([^']*)'",(root/f'backend/lang/{lang}/operations.php').read_text()))
    data[lang]=entries
assert data['id'].keys()==data['en'].keys()
for k in data['id']:
    assert set(re.findall(r':\w+',data['id'][k]))==set(re.findall(r':\w+',data['en'][k])),k
views=[]
for n in paths:
    f=root/n
    if not f.suffix=='.php':continue
    src=f.read_text()
    for k in re.findall(r"__\('operations\.([a-z_]+)'(?=\s*[,\)])",src):assert k in data['en'],(n,k)
    if n.endswith('.blade.php'):
        stack=[]
        for d in re.findall(r'@(if|elseif|else|endif|forelse|empty|endforelse|foreach|endforeach)\b',src):
            if d in ['if','forelse','foreach']:stack.append(d)
            elif d in ['endif','endforelse','endforeach']:assert stack and stack.pop()==d[3:],(n,d)
            elif d in ['else','elseif']:assert stack[-1]=='if',(n,d)
            elif d=='empty':assert stack[-1]=='forelse',(n,d)
        assert not stack,(n,stack)
        views.append(n)
assert len(views)==3,views
for mode in ['enable','results','disable_results','disable']:
    assert 'bulk_'+mode in data['en'] and 'confirm_'+mode in data['en']
for key in ['active','completed','expired','cancelled','checkpoints','in_progress','latest','approved','awaiting','returned','attention','no_failed','not_scored','unavailable']:
    assert key in data['en']
assert "->where(['patrol'=>" in (root/'backend/routes/api.php').read_text()
assert 'wire:poll.10s.visible' in (root/'backend/resources/views/inspectra/operations-board.blade.php').read_text()
assert 'tests/Fixtures/openssl-test.cnf' in (root/'backend/tests/Feature/MobileApiTest.php').read_text()
print(f'{len(data["en"])} paired EN/ID keys, 3 Blade directive checks, route-group hotfix and polling contract checked.')
# Rehearse the relevant join/snapshot semantics (not execution of the Laravel service).
db=sqlite3.connect(':memory:')
db.executescript("""
CREATE TABLE assets(id TEXT,tenant_id TEXT,asset_type_id TEXT,code TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE asset_types(id TEXT,tenant_id TEXT,asset_category_id TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE inspection_tasks(id TEXT,tenant_id TEXT,asset_id TEXT,status TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE inspection_executions(id TEXT,tenant_id TEXT,task_id TEXT,inspector_id INTEGER,status TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE inspection_submissions(id TEXT,tenant_id TEXT,execution_id TEXT,revision INT,inspector_id INT,submitted_at TEXT,summary TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE inspection_reviews(id TEXT,tenant_id TEXT,submission_id TEXT,reviewer_id INT,reviewed_at TEXT,decision TEXT,PRIMARY KEY(tenant_id,id));
CREATE TABLE safety_patrols(id TEXT,tenant_id TEXT,status TEXT,started_at TEXT,deadline_at TEXT);
INSERT INTO asset_types VALUES('type','A','cat1'),('type','B','cat1'),('other','A','cat2');
INSERT INTO assets VALUES('asset','A','type','A1'),('asset','B','type','B1'),('empty','A','type','A2'),('other','A','other','A3');
INSERT INTO inspection_tasks VALUES('t1','A','asset','completed'),('t1','B','asset','completed'),('t2','A','asset','in_progress'),('t3','A','asset','completed'),('t4','A','other','completed'),('t5','A','asset','completed');
INSERT INTO inspection_executions VALUES('e1','A','t1',1,'completed'),('e1','B','t1',1,'completed'),('e2','A','t2',1,'in_progress'),('e3','A','t3',1,'completed'),('e4','A','t4',1,'completed'),('e5','A','t5',1,'completed');
INSERT INTO inspection_submissions VALUES
 ('s1','A','e1',1,1,'2026-12-14 01:00:00','fail'),
 ('s1','B','e1',1,1,'2026-12-14 01:00:00','pass'),
 ('s2','A','e2',1,1,'2026-12-14 02:00:00','pass'),
 ('s3','A','e3',1,1,'2026-12-14 03:00:00','pass'),
 ('s4','A','e3',2,1,'2026-12-14 04:00:00','fail'),
 ('s5','A','e4',1,1,'2026-12-14 03:00:00','pass'),
 ('s6','A','e5',1,1,'2026-12-14 04:00:00','pass');
INSERT INTO inspection_reviews VALUES
 ('r1','A','s1',2,'2026-12-14 01:01:00','approve'),
 ('r1','B','s1',2,'2026-12-14 01:01:00','approve'),
 ('r2','A','s2',2,'2026-12-14 02:01:00','return'),
 ('r3','A','s3',2,'2026-12-14 03:01:00','approve'),
 ('r5','A','s5',2,'2026-12-14 03:01:00','approve'),
 ('r6','A','s6',1,'2026-12-14 04:01:00','approve');
INSERT INTO safety_patrols VALUES('p1','A','active','2026-12-14 01:00:00','2026-12-14 02:00:00'),('p2','A','active','2026-12-14 04:00:00','2026-12-14 06:00:00'),('p3','B','completed','2026-12-14 01:00:00','2026-12-14 02:00:00');
""")
latest="""FROM inspection_submissions s
JOIN inspection_executions e ON e.tenant_id=s.tenant_id AND e.id=s.execution_id
JOIN inspection_tasks t ON t.tenant_id=e.tenant_id AND t.id=e.task_id
JOIN assets a ON a.tenant_id=t.tenant_id AND a.id=t.asset_id
JOIN asset_types ty ON ty.tenant_id=a.tenant_id AND ty.id=a.asset_type_id
LEFT JOIN inspection_reviews r ON r.tenant_id=s.tenant_id AND r.submission_id=s.id
WHERE s.tenant_id=? AND s.submitted_at BETWEEN ? AND ? AND s.inspector_id=e.inspector_id
AND NOT EXISTS (SELECT 1 FROM inspection_submissions n WHERE n.tenant_id=s.tenant_id AND n.execution_id=s.execution_id AND n.revision>s.revision)"""
params=('A','2026-12-14 00:00:00','2026-12-14 05:00:00')
assert db.execute('SELECT count(*) '+latest,params).fetchone()[0]==5
approved=latest+""" AND t.status='completed' AND e.status='completed' AND r.decision='approve'
AND r.reviewer_id<>s.inspector_id AND r.reviewed_at>=s.submitted_at AND r.reviewed_at<=?"""
assert db.execute('SELECT s.id '+approved+' ORDER BY s.id',params+(params[-1],)).fetchall()==[('s1',),('s5',)]
assert db.execute('SELECT s.id '+approved+' AND ty.asset_category_id=?',params+(params[-1],'cat1')).fetchall()==[('s1',)]
assert db.execute("SELECT count(*) FROM assets a JOIN asset_types ty ON a.tenant_id=ty.tenant_id AND a.asset_type_id=ty.id WHERE a.tenant_id='A' AND ty.asset_category_id='cat1'").fetchone()[0]==2
assert db.execute("SELECT CASE WHEN status='active' AND deadline_at<? THEN 'expired' ELSE status END effective,count(*) FROM safety_patrols WHERE tenant_id=? GROUP BY effective ORDER BY effective",(params[-1],'A')).fetchall()==[('active',1),('expired',1)]
assert db.execute("SELECT status FROM safety_patrols WHERE id='p1'").fetchone()==('active',)
print('Modeled SQLite queries: tenant scoping, latest revision, final approval, category isolation, zero-history assets and effective patrol expiry passed.')
print('LIMIT: No PHP/Laravel, Blade execution, actual DB migration, MariaDB or browser/device runtime executed.')
