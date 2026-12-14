<?php
namespace App\Console\Commands;
use App\Services\Field\PushDelivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class DeliverMobilePush extends Command
{
    protected $signature='inspectra:push:deliver {--limit=25}';
    protected $description='Deliver opt-in generic Android reminders through FCM';
    public function handle(PushDelivery $svc): int {
        if(config('inspectra-field.push_enabled')!==true){$this->info('Push disabled.');return self::SUCCESS;}
        $limit=max(1,min(100,(int)$this->option('limit')));$errors=0;$sent=0;
        try{$svc->enqueue($limit);}catch(\Throwable){$this->error('Push queue generation failed.');return self::FAILURE;}
        foreach(DB::table('mobile_push_deliveries')->where('state','pending')->where('next_at','<=',now('UTC')->format('Y-m-d H:i:s'))->orderBy('next_at')->limit($limit)->pluck('id') as $id)
            try{$result=$svc->deliver($id);if($result==='sent')$sent++;if(in_array($result,['failed','retry'],true))$errors++;}catch(\Throwable){$errors++;}
        $this->info("Push accepted: $sent; Errors/retries: $errors");return $errors?self::FAILURE:self::SUCCESS;
    }
}
