<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{Crypt,DB};
final class AuditFieldOperations extends Command
{
    protected $signature='inspectra:audit-field';
    protected $description='Read-only patrol, retained-photo and mobile push integrity audit';
    public function handle(): int {
        $errors=0;$runs=0;$checks=0;$photos=0;$devices=0;
        foreach(DB::table('safety_patrols')->lazyById(100) as $r){
            $runs++;
            try{
                $s=json_decode($r->snapshot,true,32,JSON_THROW_ON_ERROR);
                $n=count($s['checkpoints']);$rows=DB::table('safety_patrol_checks')->where('tenant_id',$r->tenant_id)->where('patrol_id',$r->id)->orderBy('position')->get();
                if($n<1||$n>30||$r->position!=$rows->count()||$r->position>$n||$r->started_at>$r->earliest_finish_at||$r->earliest_finish_at>=$r->deadline_at||!in_array($r->status,['active','completed','expired','cancelled'],true)
                    ||($r->status==='completed'&&($r->position!=$n||$r->finished_at<$r->earliest_finish_at||$r->finished_at>$r->deadline_at)))$errors++;
                foreach($rows as $i=>$c){
                    $checks++;
                    if($i!=(int)$c->position||($s['checkpoints'][$i]['id']??null)!==$c->asset_id||$c->received_at<$r->started_at||$c->received_at>$r->deadline_at)$errors++;
                    if($c->photo_data!==null){
                        $photos++;$raw=base64_decode($c->photo_data,true);
                        if($raw===false||strlen($raw)!=(int)$c->photo_bytes||strlen($raw)>100000||!is_string($c->photo_hash)||!hash_equals($c->photo_hash,hash('sha256',$raw))||$c->photo_deleted_at!==null)$errors++;
                    }elseif((int)$c->photo_bytes!==0||($c->photo_hash!==null&&$c->photo_deleted_at===null))$errors++;
                }
            }catch(\Throwable){$errors++;}
        }
        foreach(DB::table('mobile_push_devices')->orderBy('token_id')->cursor() as $d){
            $devices++;
            try{if(!hash_equals($d->registration_hash,hash('sha256',Crypt::decryptString($d->registration_cipher))))$errors++;}catch(\Throwable){$errors++;}
        }
        $this->info("Patrols: $runs; Checkpoints: $checks; Retained patrol photos: $photos; Push registrations: $devices; Errors: $errors");
        return $errors?self::FAILURE:self::SUCCESS;
    }
}
