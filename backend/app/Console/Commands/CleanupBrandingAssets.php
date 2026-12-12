<?php
namespace App\Console\Commands;
use App\Support\Ui\TenantBrandingAssets;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Storage};
final class CleanupBrandingAssets extends Command {
 protected $signature='inspectra:cleanup-branding-assets {--apply : Actually delete unreferenced files} {--grace=24 : Minimum age in hours}';
 protected $description='Reconcile private branding files; dry run by default';
 public function handle(): int {
  $grace=filter_var($this->option('grace'),FILTER_VALIDATE_INT);if($grace===false||$grace<1||$grace>8760)return self::FAILURE;
  $disk=Storage::disk('local');$cutoff=now()->subHours($grace)->timestamp;$count=0;
  foreach($disk->allFiles(TenantBrandingAssets::ROOT) as $path){if(!preg_match('~^branding/tenants/([0-9a-hjkmnp-tv-zA-HJKMNP-TV-Z]{26})/(logos|favicons)/[0-9a-hjkmnp-tv-z]{26}\.png$~D',$path,$m))continue;
   DB::transaction(function()use($disk,$path,$m,$cutoff,&$count){$tenant=DB::table('tenants')->where('id',$m[1])->lockForUpdate()->first();if(!$tenant||!$disk->exists($path)||$disk->lastModified($path)>$cutoff)return;
    foreach(DB::table('tenant_branding_assets')->where('tenant_id',$m[1])->get() as $row){$meta=json_decode($row->metadata??'null',true,512,JSON_THROW_ON_ERROR);if(($meta['path']??null)===$path)return;}
    if($this->option('apply')&&!$disk->delete($path))throw new \RuntimeException('Branding cleanup failed.');$count++;
   });
  }$this->info(($this->option('apply')?'Deleted: ':'Dry-run candidates: ').$count);return self::SUCCESS;
 }
}
