<?php
namespace App\Console\Commands;
use App\Services\Field\PhotoRetention;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class PurgeMobilePhotos extends Command
{
    protected $signature='inspectra:photos:purge {--limit=250} {--dry-run}';
    protected $description='Remove expired mobile photo content while retaining historical metadata';
    public function handle(PhotoRetention $svc): int {
        $limit=max(1,min(1000,(int)$this->option('limit')));$count=0;$errors=0;$now=now('UTC')->format('Y-m-d H:i:s');
        $patrol=DB::table('safety_patrol_checks')->whereNotNull('photo_data')->where('photo_expires_at','<=',$now)->orderBy('photo_expires_at')->limit($limit)->get(['id','tenant_id']);
        // Avoid starving expired completed rows behind in-progress or returned submissions.
        $inspection=DB::table('inspection_answers as a')->join('inspection_executions as e',fn($j)=>$j->on('e.tenant_id','=','a.tenant_id')->on('e.id','=','a.execution_id'))
            ->where('e.status','completed')->where('a.mobile_photo_expires_at','<=',$now)->orderBy('a.mobile_photo_expires_at')->limit($limit)->get(['a.id','a.tenant_id']);
        $offline=DB::table('offline_field_reports')->where('photo_bytes','>',0)->where('photo_expires_at','<=',$now)->orderBy('photo_expires_at')->limit($limit)->get(['id','tenant_id']);
        if($this->option('dry-run')){$this->info('Candidates: '.($patrol->count()+$inspection->count()+$offline->count()).' (approval/hash rechecked before deletion)');return self::SUCCESS;}
        foreach([['patrol',$patrol],['inspection',$inspection]] as [$kind,$rows])foreach($rows as $row)
            try{$count+=(int)$svc->$kind($row->tenant_id,$row->id);}catch(\Throwable){$errors++;}
        foreach($offline as $row)try{$count+=(int)app(\App\Services\Field\OfflineReports::class)->purge($row->tenant_id,$row->id);}catch(\Throwable){$errors++;}
        $this->info("Photo payloads removed: $count; Errors: $errors");return $errors?self::FAILURE:self::SUCCESS;
    }
}
