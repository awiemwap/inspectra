<?php
namespace App\Support\Ui;
use App\Models\{Tenant,TenantMembership,User};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class TenantBrandingAssets {
 public const ROOT='branding/tenants';
 private function authorize(string $kind,bool $owner=false,bool $lock=false): string {
  abort_unless(in_array($kind,['logo','favicon'],true),404);$id=app(TenantContext::class)->id();$user=auth()->user();abort_unless($user instanceof User,403);
  $q=Tenant::query()->whereKey($id)->where('status','active');if($lock)$q->lockForUpdate();abort_unless($q->first(),403);
  $q=TenantMembership::query()->where('tenant_id',$id)->where('user_id',$user->id)->where('status','active');if($owner)$q->where('role','owner');if($lock)$q->lockForUpdate();abort_unless($q->first(),403);return $id;
 }
 public function allowed(string $kind): bool {$a=config('inspectra-branding.allowed_assets',[]);return is_array($a)&&in_array($kind,['logo','favicon'],true)&&in_array($kind,$a,true);}
 private function snapshot(string $id,string $kind): array {$r=DB::table('tenant_branding_assets')->where('tenant_id',$id)->where('kind',$kind)->first();$metadata=isset($r->metadata)?json_decode($r->metadata,true):null;return ['revision'=>(int)($r->revision??0),'metadata'=>is_array($metadata)?$metadata:null];}
 public function read(string $kind): array {return $this->snapshot($this->authorize($kind),$kind);}
 public static function validPath(string $path,string $id,string $kind): bool {return preg_match('~^'.preg_quote(self::ROOT.'/'.$id.'/'.$kind.'s/','~').'[0-9a-hjkmnp-tv-z]{26}\.png$~D',$path)===1;}
 public function upload(string $kind,string $bytes,int $expected): void {
  $id=$this->authorize($kind,true);abort_unless($this->allowed($kind),403);$image=app(BrandingImage::class)->process($kind,$bytes);
  $path=self::ROOT.'/'.$id.'/'.$kind.'s/'.strtolower((string)Str::ulid()).'.png';$png=$image['bytes'];unset($image['bytes']);$image['path']=$path;
  $this->change($id,$kind,$expected,$image,$png);
 }
 public function remove(string $kind,int $expected): void {$this->change($this->authorize($kind,true),$kind,$expected,null,null);}
 private function change(string $id,string $kind,int $expected,?array $meta,?string $png): void {
  app(\App\Services\Saas\CommercialGate::class)->authorize('branding.custom','write');
  // File creation and reconciliation share the tenant row lock. Never delete old data before commit.
  $created=null;$old=null;
  try{DB::transaction(function()use($id,$kind,$expected,$meta,$png,&$created,&$old){
   abort_unless($this->authorize($kind,true,true)===$id,403);if($meta!==null)abort_unless($this->allowed($kind),403);
   $before=$this->snapshot($id,$kind);if($before['revision']!==$expected)throw ValidationException::withMessages(['asset'=>__('inspectra-ui.brand_asset_conflict')]);
   if($meta===null&&$before['metadata']===null)return;
   app(\App\Services\Saas\StorageQuota::class)->check($id,(int)($before['metadata']['size']??0),strlen($png??''),'branding.custom');
   if($meta!==null){$created=$meta['path'];if(!Storage::disk('local')->put($created,$png,['visibility'=>'private']))throw new \RuntimeException('Branding storage write failed.');}
   $old=$before['metadata']['path']??null;$revision=$expected+1;$now=now();$json=$meta===null?null:json_encode($meta,JSON_THROW_ON_ERROR);
   $q=DB::table('tenant_branding_assets')->where('tenant_id',$id)->where('kind',$kind);$values=['revision'=>$revision,'metadata'=>$json,'updated_at'=>$now];if($q->exists())$q->update($values);else DB::table('tenant_branding_assets')->insert($values+['tenant_id'=>$id,'kind'=>$kind,'created_at'=>$now]);
   DB::table('tenant_branding_asset_events')->insert(['tenant_id'=>$id,'kind'=>$kind,'revision'=>$revision,'actor_id'=>auth()->id(),'event'=>$meta===null?'remove':($old===null?'upload':'replace'),'previous_metadata'=>$before['metadata']===null?null:json_encode($before['metadata'],JSON_THROW_ON_ERROR),'new_metadata'=>$json,'created_at'=>$now]);
  });}catch(\Throwable $e){/* Commit outcome may be uncertain: reconciliation safely removes unreferenced files. */throw $e;}
  // Defer cleanup to reconciliation, including when called within an outer transaction.
 }
 public function history(string $kind): array {return DB::table('tenant_branding_asset_events')->where('tenant_id',$this->authorize($kind,true))->where('kind',$kind)->orderByDesc('revision')->limit(20)->get()->all();}
 public function image(string $kind): ?string {
  $id=$this->authorize($kind);if(!app(\App\Services\Saas\CommercialGate::class)->allows('branding.custom','read') || !$this->allowed($kind))return null;$m=$this->snapshot($id,$kind)['metadata'];if(!is_array($m)||!is_string($m['path']??null)||!self::validPath($m['path'],$id,$kind)||!is_string($m['sha256']??null))return null;
  try {$disk=Storage::disk('local');if(!$disk->exists($m['path'])||$disk->size($m['path'])>2097152)return null;$bytes=$disk->get($m['path']);return is_string($bytes)&&strlen($bytes)<=2097152&&hash_equals($m['sha256'],hash('sha256',$bytes))?$bytes:null;} catch (\League\Flysystem\FilesystemException $e) {return null;}
 }
}
