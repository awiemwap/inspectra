<?php
namespace App\Support\Ui;
final class LocalizationAudit {
 public const CATALOGS=['core','findings','inspection-execution','inspection-management','inspectra-ui','work-orders','localization','inspectra-preferences','dashboard','field','operations','offline','followup','asset-report'];
 public static function inspect(string $root): array {
  $errors=[];$warnings=[];$catalogs=[];$references=[];
  foreach(self::CATALOGS as $group) foreach(['en','id'] as $locale){
   $path="$root/lang/$locale/$group.php";
   if(!is_file($path)){ $errors[]="Missing catalog: $locale/$group";continue; }
   $catalogs[$locale][$group]=require $path;
  }
  $check=function(string $key,string $source)use(&$errors,&$references,$catalogs){
   $references[$key]=true;[$group,$name]=explode('.',$key,2);
   foreach(['en','id'] as $locale) if(!isset($catalogs[$locale][$group][$name])) $errors[]="$source: missing $locale/$key";
  };
  foreach(self::CATALOGS as $group){
   $en=$catalogs['en'][$group]??[];$id=$catalogs['id'][$group]??[];
   foreach(array_unique([...array_keys($en),...array_keys($id)]) as $key){
    $check("$group.$key",'catalog parity');
    foreach(['en'=>$en,'id'=>$id] as $locale=>$entries) if(isset($entries[$key])&&(!is_string($entries[$key])||trim($entries[$key])===''))$errors[]="Empty or invalid $locale/$group.$key";
    if(is_string($en[$key]??null)&&is_string($id[$key]??null)){
     $tokens=static function(string $s):array{preg_match_all('/(?<![\\w:]):[A-Za-z_][A-Za-z0-9_]*/',$s,$m);$a=array_unique($m[0]);sort($a);return $a;};
     if($tokens($en[$key])!==$tokens($id[$key]))$errors[]="Placeholder mismatch: $group.$key";
    }
   }
  }
  $dynamic=[
   'inspectra-preferences'=>['invalid','conflict','locale','theme','layout','appearance','density'],
   'core'=>['active','inactive','suspended','owner','admin','supervisor','inspector','viewer','location_management'],
   'inspection-management'=>['daily','weekly','monthly','quarterly','semiannual','annual','custom','site','building','area','asset','mon','tue','wed','thu','fri','sat','sun'],
   'inspectra-ui'=>['theme_layout','theme_appearance','theme_density','theme_sidebar','theme_top','theme_light','theme_dark','theme_system','theme_comfortable','theme_standard','theme_compact','theme_desktop','theme_tablet','theme_mobile','total','open','closed','overdue','closure','compliance','average','rework','firstPass','severity','aging','trend','pic','repeat'],
   'findings'=>['code','name','root_cause','immediate_action','corrective_action','preventive_action','acceptance_criteria'],
   'inspection-execution'=>['invalid_sample','stale_sample','mock_location','geofence_missing','poor_accuracy','outside_geofence','inactive_asset','qr_required','invalid_qr','qr_mismatch_or_revoked','failed_check','unexpected_boolean','below_minimum','above_maximum','before_minimum_date','after_maximum_date','unclassified'],
  ];
  foreach (glob($root.'/app/Enums/*.php') ?: [] as $enumFile) {
   preg_match_all("~case\\s+\\w+\\s*=\\s*'([a-z_]+)'~", file_get_contents($enumFile), $matches);
   $dynamic['core']=array_unique([...$dynamic['core'],...$matches[1]]);
  }
  foreach($dynamic as $group=>$keys)foreach($keys as $key)$check("$group.$key",'dynamic registry');
  $groups=implode('|',array_map(fn($s)=>preg_quote($s,'~'),self::CATALOGS));
  foreach(['app','resources','routes'] as $dir){
   if(!is_dir("$root/$dir"))continue;
   foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$dir",\FilesystemIterator::SKIP_DOTS)) as $file){
    if(!$file->isFile()||!preg_match('/\.(php|js|ts|vue)$/',$file->getFilename())||$file->getFilename()===basename(__FILE__))continue;
    $s=file_get_contents($file->getPathname());$source=substr($file->getPathname(),strlen($root)+1);
    preg_match_all("~(?:\\b(?:__|trans|trans_choice|TranslationMonitor::translate)\\s*\\(|@lang\\s*\\()\\s*(['\"])((?:$groups)\\.[A-Za-z0-9_]+)\\1~",$s,$m);
    foreach($m[2] as $key)$check($key,$source);
    if(str_ends_with($source,'Labels.php')){preg_match_all("~['\"]((?:$groups)\\.[A-Za-z0-9_]+)['\"]~",$s,$m);foreach($m[1] as $key)$check($key,$source);}
    preg_match_all('~->(?:label|title|modalHeading|helperText)\(\s*([\'\"])([A-Z][^\r\n\'\"]*)\1~',$s,$m);
    foreach($m[2] as $candidate) if (!(str_ends_with(str_replace('\\','/',$source),'app/Support/Ui/LocaleMenu.php') && in_array($candidate,['English','Bahasa Indonesia'],true))) $warnings[]="$source: $candidate";
   }
  }
  $warnings=array_merge($warnings, UiStringAudit::inspect($root));
  return ['errors'=>array_values(array_unique($errors)),'warnings'=>array_values(array_unique($warnings)),'keys'=>count($references)];
 }
}
