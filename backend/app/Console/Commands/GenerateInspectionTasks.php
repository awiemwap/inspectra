<?php
namespace App\Console\Commands;
use App\Models\{User,InspectionSchedule};
use App\Tenancy\{TenantContext,TenantPermissions};
use App\Services\InspectionTaskGenerator;
use Illuminate\Console\Command;
final class GenerateInspectionTasks extends Command {
 protected $signature='inspectra:generate-tasks {tenant} {user} {--limit=30}';
 protected $description='Generate due inspection tasks for an explicitly authorized tenant and user';
 public function handle(): int {
  $context=app(TenantContext::class); $context->clear();
  try {
   $user=User::query()->where('email',$this->argument('user'))->firstOrFail();
   auth()->setUser($user); $context->activate($user,$this->argument('tenant'));
   app(TenantPermissions::class)->authorize('schedules.manage');
   $limit=filter_var($this->option('limit'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>100]]);
   if($limit===false){$this->error('Limit must be 1–100.');return self::FAILURE;}
   $until=new \DateTimeImmutable('now',new \DateTimeZone('UTC'));
   $failed=false;
   foreach(InspectionSchedule::query()->where('is_active',true)->select('id')->lazyById(100) as $s){
    try {$r=app(InspectionTaskGenerator::class)->run($s->id,$until,$limit);$this->line($s->id.' '.json_encode($r));}
    catch(\Throwable $e){report($e);$this->error('Generation failed for '.$s->id);$failed=true;}
   }
   return $failed?self::FAILURE:self::SUCCESS;
  } finally { $context->clear(); auth()->forgetGuards(); }
 }
}
