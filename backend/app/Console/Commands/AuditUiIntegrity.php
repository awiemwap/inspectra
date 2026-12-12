<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class AuditUiIntegrity extends Command {
 protected $signature='inspectra:audit-ui-integrity';
 protected $description='Read-only UI settings and audit revision integrity checks';
 public function handle(): int {
  $errors=0;
  $specs=[
   ['platform_ui_settings','platform_ui_setting_events',[],[]],
   ['tenant_ui_settings','tenant_branding_events',['tenant_id'],['tenant_id']],
   ['tenant_branding_assets','tenant_branding_asset_events',['tenant_id','kind'],['tenant_id','kind']],
   ...array_map(fn($t)=>[$t,$t.'_events',['id'],['subject_id']],['user_ui_preferences','tenant_user_ui_preferences','tenant_user_ui_policies'])
  ];
  foreach($specs as [$table,$events,$keys,$eventKeys]) {
   $bad=0;
   foreach(DB::table($table)->orderBy($keys[0]??'id')->when(count($keys)>1,fn($q)=>$q->orderBy($keys[1]))->lazy(200) as $row){
    $q=DB::table($events);foreach($keys as $i=>$key)$q->where($eventKeys[$i],$row->$key);
    $stats=$q->selectRaw('COUNT(*) as n, MIN(revision) as lo, MAX(revision) as hi')->first();
    $rev=(int)$row->revision;
    if((int)$stats->n!==$rev||($rev>0&&((int)$stats->lo!==1||(int)$stats->hi!==$rev)))$bad++;
   }
   $orphans=DB::table($events.' as e')->whereNotExists(function($q)use($table,$keys,$eventKeys){$q->selectRaw('1')->from($table.' as s');foreach($keys as $i=>$key)$q->whereColumn('s.'.$key,'e.'.$eventKeys[$i]);})->count();
   $bad+=$orphans;$errors+=$bad;$this->line($table.': '.$bad.' anomalies');
  }
  $bad=DB::table('tenant_branding as b')->leftJoin('tenant_ui_settings as u','u.tenant_id','=','b.tenant_id')->whereNull('u.tenant_id')->count();
  $bad+=DB::table('tenant_ui_settings as u')->leftJoin('tenant_branding as b','b.tenant_id','=','u.tenant_id')->whereNull('b.tenant_id')->count();
  $bad+=DB::table('platform_ui_settings')->where('id',1)->count()===1?0:1;
  $errors+=$bad;$this->line('settings pairs and singleton: '.$bad.' anomalies');
  $this->info('Total anomalies: '.$errors);return $errors===0?self::SUCCESS:self::FAILURE;
 }
}
