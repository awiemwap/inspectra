<?php
namespace App\Console\Commands;
use App\Support\Ui\VendorLocalizationAudit;
use Illuminate\Console\Command;
final class AuditVendorLocalization extends Command
{
    protected $signature = 'inspectra:audit-vendor-localization {--strict}';
    protected $description = 'Audit installed Filament and Laravel validation translations';
    public function handle(): int
    {
        $result = VendorLocalizationAudit::inspect(base_path(), null, app('translator')->getLoader()->namespaces());
        foreach ($result['errors'] as $error) $this->error($error);
        foreach ($result['warnings'] as $warning) $this->warn($warning);
        $this->info(sprintf('%d files; %d keys; %d errors; %d warnings', $result['files'],$result['keys'],count($result['errors']),count($result['warnings'])));
        return $this->option('strict') && $result['errors'] ? self::FAILURE : self::SUCCESS;
    }
}
