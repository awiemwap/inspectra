<?php
namespace App\Console\Commands;
use App\Services\Field\PushDelivery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
final class DiagnoseMobilePush extends Command {
    protected $signature='inspectra:push:diagnose {--probe : Request an OAuth token (no push message)}';
    protected $description='Check FCM configuration and aggregate delivery status without revealing credentials or device tokens';
    public function handle(PushDelivery $svc): int {
        $status=$svc->diagnosis((bool)$this->option('probe'));
        $this->info('Firebase: '.$status);
        $this->info('Registered devices: '.DB::table('mobile_push_devices')->count());
        foreach(['pending','sent','failed','cancelled'] as $state)
            $this->info($state.': '.DB::table('mobile_push_deliveries')->where('state',$state)->count());
        return in_array($status,['configured','oauth_ok'],true)?self::SUCCESS:self::FAILURE;
    }
}
