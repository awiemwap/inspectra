<?php
namespace App\Support\Ui;
use App\Models\{User,Tenant,TenantMembership};
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Foundation only: no session, panel or locale mutation. All subjects are derived from auth. */
final class UserPreferences {
 private function invalid(string $key='invalid'): never {
  throw ValidationException::withMessages(['preferences'=>__('inspectra-preferences.'.$key)]);
 }
 private function actor(bool $lock=false): int {
  $user=auth()->user(); abort_unless($user instanceof User,403);
  $q=User::query()->whereKey($user->getKey()); if($lock)$q->lockForUpdate();
  abort_unless($q->first(),403); return (int)$user->getKey();
 }
 private function scope(string $kind,bool $lock=false): array {
  $uid=$this->actor($lock);
  if($kind==='global')return ['user_ui_preferences',['user_id'=>$uid],$uid];
  abort_unless(in_array($kind,['tenant','policy'],true),403);
  $id=app(TenantContext::class)->id();
  $q=Tenant::query()->whereKey($id)->where('status','active'); if($lock)$q->lockForUpdate(); abort_unless($q->first(),403);
  $q=TenantMembership::query()->where('tenant_id',$id)->where('user_id',$uid)->where('status','active');
  if($kind==='policy')$q->where('role','owner'); if($lock)$q->lockForUpdate(); abort_unless($q->first(),403);
  return $kind==='policy'?['tenant_user_ui_policies',['tenant_id'=>$id],$uid]:['tenant_user_ui_preferences',['tenant_id'=>$id,'user_id'=>$uid],$uid];
 }
 private function snapshot(string $table,array $where,bool $lock=false): array {
  $query=DB::table($table)->where($where); if($lock)$query->lockForUpdate();
  $row=$query->first();
  $data=json_decode($row->settings??'[]',true); $data=is_array($data)?$data:[]; ksort($data);
  return ['settings'=>$data,'revision'=>(int)($row->revision??0),'id'=>$row->id??null];
 }
 public function read(string $kind): array {[$table,$where]=$this->scope($kind); return $this->snapshot($table,$where);}
 public function platformAllowed(): array {
  $fields=config('inspectra-preferences.allowed_fields',[]);
  return array_values(array_intersect(array_keys(PlatformThemeSettings::FIELDS),is_array($fields)?array_filter($fields,'is_string'):[]));
 }
 public function allowed(): array {
  [, $where]=$this->scope('tenant');
  return $this->allowedFor($where['tenant_id']);
 }
 private function allowedFor(string $tenant,bool $lock=false): array {
  $p=$this->snapshot('tenant_user_ui_policies',['tenant_id'=>$tenant],$lock);
  $fields=$p['revision']===0?config('inspectra-preferences.tenant_defaults',[]):($p['settings']['allowed']??[]);
  return array_values(array_intersect($this->platformAllowed(),is_array($fields)?array_filter($fields,'is_string'):[]));
 }
 private function clean(string $kind,array $input,?string $tenant=null): array {
  if(count($input)>4)$this->invalid();
  if($kind==='policy'){
   if(array_keys($input)!==['allowed']||!is_array($input['allowed'])||!array_is_list($input['allowed'])||count($input['allowed'])>4)$this->invalid();
   $out=[];foreach($input['allowed'] as $v){if(!is_string($v)||!in_array($v,$this->platformAllowed(),true)||in_array($v,$out,true))$this->invalid();$out[]=$v;} sort($out);return ['allowed'=>$out];
  }
  $allowed=$kind==='global'?(config('inspectra-preferences.allow_language')===true?['locale']:[]):$this->allowedFor($tenant,true);
  foreach($input as $k=>$v){
   if(!in_array($k,$allowed,true)||!is_string($v))$this->invalid();
   if($kind==='global'){if(!app(LocaleRegistry::class)->supports($v))$this->invalid();}
   elseif(!in_array($v,PlatformThemeSettings::FIELDS[$k],true))$this->invalid();
  } ksort($input);return $input;
 }
 public function save(string $kind,array $input,int $expected): void {
  $initial=$this->scope($kind);
  DB::transaction(function()use($kind,$input,$expected,$initial){
   [$table,$where,$uid]=$this->scope($kind,true);abort_unless([$table,$where,$uid]===$initial,403);
   $clean=$this->clean($kind,$input,$where['tenant_id']??null);$before=$this->snapshot($table,$where,true);
   if($before['revision']!==$expected)$this->invalid('conflict');
   if($before['settings']===$clean)return;
   $revision=$expected+1;$now=now();$values=['settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'revision'=>$revision,'updated_at'=>$now];
   if($before['id']===null)$id=DB::table($table)->insertGetId($where+$values+['created_at'=>$now]);
   else {$id=$before['id'];if(DB::table($table)->where($where)->where('id',$id)->where('revision',$expected)->update($values)!==1)$this->invalid('conflict');}
   DB::table($table.'_events')->insert(['subject_id'=>$id,'actor_id'=>$uid,'revision'=>$revision,'previous_settings'=>json_encode($before['settings'],JSON_THROW_ON_ERROR),'new_settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'created_at'=>$now]);
  });
 }
 public function reset(string $kind,int $expected): void {
  abort_unless(in_array($kind,['global','tenant'],true),403);$this->save($kind,[],$expected);
 }
 public function history(string $kind): array {
  [$table,$where]=$this->scope($kind);$id=$this->snapshot($table,$where)['id'];
  return $id===null?[]:DB::table($table.'_events')->where('subject_id',$id)->orderByDesc('revision')->limit(20)->get()->all();
 }
 public function locale(): ?string {
  $value=$this->read('global')['settings']['locale']??null;
  return config('inspectra-preferences.allow_language')===true&&app(LocaleRegistry::class)->supports($value)?$value:null;
 }
 public function previewTheme(array $raw, ?array $base=null): array {
  $allowed=$this->allowed();$base??=app(TenantBrandingSettings::class)->resolved();
  $theme=app(ThemeResolver::class)->resolve($base['theme'],[],$raw,$allowed);
  $theme['tokens']['primary']=$base['primary_color'];return $theme;
 }
 public function effectiveTheme(?array $base=null): array {return $this->previewTheme($this->read('tenant')['settings'],$base);}
}
