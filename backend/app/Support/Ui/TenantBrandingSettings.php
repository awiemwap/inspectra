<?php
namespace App\Support\Ui;
use App\Models\{Tenant,TenantMembership,User};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class TenantBrandingSettings {
 public const BRAND=['brand_name','tagline','primary_color','hide_powered_by'];
 private function authorize(bool $owner=false,bool $lock=false): string {
  $id=app(TenantContext::class)->id(); $user=auth()->user(); abort_unless($user instanceof User,403);
  $q=Tenant::query()->whereKey($id)->where('status','active'); if($lock)$q->lockForUpdate(); abort_unless($q->first(),403);
  $q=TenantMembership::query()->where('tenant_id',$id)->where('user_id',$user->id)->where('status','active'); if($owner)$q->where('role','owner'); if($lock)$q->lockForUpdate(); abort_unless($q->first(),403); return $id;
 }
 public function allowed(): array {
  $fields=config('inspectra-branding.allowed_fields',[]); $fields=is_array($fields)?$fields:[];
  $allowed=array_values(array_intersect([...array_keys(PlatformThemeSettings::FIELDS),'brand_name','tagline','primary_color'],array_filter($fields,'is_string')));
  if(config('inspectra-branding.allow_hide_powered_by')===true)$allowed[]='hide_powered_by'; return $allowed;
 }
 private function invalid(): never {throw ValidationException::withMessages(['branding'=>__('inspectra-ui.branding_invalid')]);}
 public static function contrast(string $hex): float {
  if(!preg_match('/^#[0-9a-fA-F]{6}$/D',$hex))return 0;
  $rgb=array_map(fn($v)=>hexdec($v)/255,str_split(substr($hex,1),2));$rgb=array_map(fn($v)=>$v<=0.04045?$v/12.92:(($v+0.055)/1.055)**2.4,$rgb);
  return 1.05/(0.2126*$rgb[0]+0.7152*$rgb[1]+0.0722*$rgb[2]+0.05);
 }
 private function clean(array $input): array {
  $out=[];foreach($input as $k=>$v){if(!in_array($k,$this->allowed(),true))$this->invalid();
   if(isset(PlatformThemeSettings::FIELDS[$k])){if(!is_string($v)||!in_array($v,PlatformThemeSettings::FIELDS[$k],true))$this->invalid();}
   elseif($k==='hide_powered_by'){if(!is_bool($v))$this->invalid();}
   elseif($k==='primary_color'){if(!is_string($v)||self::contrast($v)<4.5)$this->invalid();$v=strtolower($v);}
   else {if(!is_string($v)||!mb_check_encoding($v,'UTF-8'))$this->invalid();$v=trim($v);if(mb_strlen($v)>($k==='brand_name'?80:160)||($k==='brand_name'&&$v==='')||preg_match('/[<>\p{C}]/u',$v))$this->invalid();}
   $out[$k]=$v;
  }ksort($out);return $out;
 }
 private function snapshot(string $id): array {
  $row=DB::table('tenant_ui_settings as u')->leftJoin('tenant_branding as b','b.tenant_id','=','u.tenant_id')->where('u.tenant_id',$id)->select('u.settings as ui','b.settings as brand','u.revision')->first();
  $ui=json_decode($row->ui??'[]',true);$brand=json_decode($row->brand??'[]',true);$settings=array_merge(is_array($ui)?$ui:[],is_array($brand)?$brand:[]);ksort($settings);return ['settings'=>$settings,'revision'=>(int)($row->revision??0)];
 }
 public function read(): array {return $this->snapshot($this->authorize());}
 public function resolved(): array {
  $raw=$this->read()['settings'];$safe=[];foreach($raw as $k=>$v){try{$safe+=$this->clean([$k=>$v]);}catch(ValidationException){}}
  $theme=app(ThemeResolver::class)->resolve(app(ThemeResolver::class)->platform(),$safe);$brand=array_intersect_key($safe,array_flip(self::BRAND));return ['theme'=>$theme,'branding'=>$brand,'primary_color'=>$brand['primary_color']??$theme['tokens']['primary']];
 }
 public function history(): array {return DB::table('tenant_branding_events')->where('tenant_id',$this->authorize(true))->orderByDesc('revision')->limit(20)->get()->all();}
 public function save(array $input,int $expected): void {
  app(\App\Services\Saas\CommercialGate::class)->authorize('branding.custom','write');
  if (($input['hide_powered_by']??false)===true) app(\App\Services\Saas\CommercialGate::class)->authorize('branding.remove_attribution','write');
  $id=$this->authorize(true);$clean=$this->clean($input);
  DB::transaction(function()use($id,$clean,$expected){abort_unless($this->authorize(true,true)===$id,403);$before=$this->snapshot($id);if($before['revision']!==$expected)throw ValidationException::withMessages(['branding'=>__('inspectra-ui.branding_conflict')]);if($before['settings']===$clean)return;
   $revision=$expected+1;$now=now();$ui=array_intersect_key($clean,PlatformThemeSettings::FIELDS);$brand=array_intersect_key($clean,array_flip(self::BRAND));
   foreach(['tenant_ui_settings'=>$ui,'tenant_branding'=>$brand] as $table=>$data){$values=['settings'=>json_encode($data,JSON_THROW_ON_ERROR),'updated_at'=>$now];if($table==='tenant_ui_settings')$values['revision']=$revision;$q=DB::table($table)->where('tenant_id',$id);if($q->exists())$q->update($values);else DB::table($table)->insert($values+['tenant_id'=>$id,'created_at'=>$now]);}
   DB::table('tenant_branding_events')->insert(['tenant_id'=>$id,'actor_id'=>auth()->id(),'revision'=>$revision,'previous_settings'=>json_encode($before['settings'],JSON_THROW_ON_ERROR),'new_settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'created_at'=>$now]);
  });
 }
 public function reset(int $expected): void {$this->save([],$expected);}
}
