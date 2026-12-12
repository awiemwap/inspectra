<?php
namespace App\Console\Commands;
use App\Support\Ui\LocalizationAudit;
use Illuminate\Console\Command;
final class AuditLocalization extends Command {
 protected $signature='inspectra:audit-localization {--strict : Return failure for catalog or registered reference errors}';
 protected $description='Audit INSPECTRA translation catalogs and UI references';
 public function handle(): int {
  $result=LocalizationAudit::inspect(base_path());
  foreach($result['errors'] as $error)$this->error($error);
  foreach($result['warnings'] as $warning)$this->warn('Review: '.$warning);
  $this->info(sprintf('%d keys checked; %d errors; %d review candidates',$result['keys'],count($result['errors']),count($result['warnings'])));
  return $this->option('strict')&&$result['errors']?self::FAILURE:self::SUCCESS;
 }
}
