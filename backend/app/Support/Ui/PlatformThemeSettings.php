<?php
namespace App\Support\Ui;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
final class PlatformThemeSettings {
 public const FIELDS=['theme'=>ThemeRegistry::THEMES,'layout'=>ThemeRegistry::LAYOUTS,'appearance'=>ThemeRegistry::APPEARANCES,'density'=>ThemeRegistry::DENSITIES];
 public static function authorized(): bool {
  $user=auth()->user();
  return $user instanceof User && User::query()->whereKey($user->getKey())->where('is_super_admin',true)->exists();
 }
 public function read(): array {
  if (!Schema::hasTable('platform_ui_settings')) return ['settings'=>[], 'revision'=>0];
  $row=DB::table('platform_ui_settings')->where('id',1)->first();
  $settings=json_decode($row->settings??'null',true);
  return ['settings'=>is_array($settings)?$settings:[], 'revision'=>(int)($row->revision??0)];
 }
 public function history(): array {abort_unless(self::authorized(),403);return DB::table('platform_ui_setting_events')->orderByDesc('revision')->limit(20)->get()->all();}
 public function save(array $input,int $expected): void {
  abort_unless(self::authorized(),403);
  if(count($input)!==count(self::FIELDS)) throw ValidationException::withMessages(['draft'=>__('inspectra-ui.theme_invalid')]);
  $clean=[];foreach(self::FIELDS as $key=>$allowed){$v=$input[$key]??null;if(!is_string($v)||!in_array($v,$allowed,true))throw ValidationException::withMessages(['draft'=>__('inspectra-ui.theme_invalid')]);$clean[$key]=$v;}
  DB::transaction(function()use($clean,$expected){
   $actor=User::query()->whereKey(auth()->id())->lockForUpdate()->first();abort_unless($actor?->is_super_admin===true,403);
   $row=DB::table('platform_ui_settings')->where('id',1)->lockForUpdate()->first();abort_unless($row,503);
   if((int)$row->revision!==$expected)throw ValidationException::withMessages(['draft'=>__('inspectra-ui.theme_conflict')]);
   $before=json_decode($row->settings??'null',true);
   $before=is_array($before)?$before:[];
   if(count($before)===count($clean) && array_intersect_assoc($clean, array_filter($before, 'is_string'))===$clean)return;
   $revision=$expected+1;$now=now();
   DB::table('platform_ui_settings')->where('id',1)->update(['settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'revision'=>$revision,'updated_at'=>$now]);
   DB::table('platform_ui_setting_events')->insert(['revision'=>$revision,'actor_id'=>$actor->id,'previous_settings'=>json_encode($before,JSON_THROW_ON_ERROR),'new_settings'=>json_encode($clean,JSON_THROW_ON_ERROR),'created_at'=>$now]);
  });
 }
}
