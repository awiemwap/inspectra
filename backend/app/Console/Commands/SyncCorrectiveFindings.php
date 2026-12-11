<?php
namespace App\Console\Commands;
use App\Models\{User,InspectionTask};
use App\Services\CorrectiveFindingFoundation;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Console\Command;
final class SyncCorrectiveFindings extends Command {
 protected $signature='inspectra:sync-findings {tenant} {user}';
 protected $description='Backfill operational findings from approved inspections for one tenant';
 public function handle(): int {
  $context=app(TenantContext::class);$context->clear();
  try {
   $user=User::query()->where('email',$this->argument('user'))->firstOrFail();auth()->setUser($user);$context->activate($user,$this->argument('tenant'));
   app(TenantPermissions::class)->authorize('inspections.verify');$total=0;
   foreach(InspectionTask::query()->where('status','completed')->select('id')->lazyById(100) as $task)$total+=app(CorrectiveFindingFoundation::class)->synchronize($task->id);
   $this->info('Created: '.$total);return self::SUCCESS;
  } finally {$context->clear();auth()->forgetGuards();}
 }
}
