<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
final class InspectionQuestionRules {
 private static function fail(string $key,string $message): never { throw ValidationException::withMessages([$key=>$message]); }
 public static function config(string $type,array $data): array {
 $rules=match($type){
 'pass_fail_na'=>['allow_na'=>'sometimes|boolean'],
 'boolean'=>['expected'=>'nullable|in:yes,no'],
 'number'=>['unit'=>'nullable|string|max:30','min'=>'nullable|numeric','max'=>'nullable|numeric'],
 'text','textarea'=>['max_length'=>'nullable|integer|min:1|max:5000'],
 'date'=>['min_date'=>'nullable|date_format:Y-m-d','max_date'=>'nullable|date_format:Y-m-d'],
 'single_select','multiple_select'=>['options'=>'required|string|max:10000'],
 'photo','signature','severity'=>[],
 default=>self::fail('type','Unknown question type.')};
 $v=validator($data,$rules)->validate();
 if(isset($v['min'],$v['max']) && (float)$v['min']>(float)$v['max']) self::fail('config.max','Maximum must be at least minimum.');
 if(isset($v['min_date'],$v['max_date']) && $v['min_date']>$v['max_date']) self::fail('config.max_date','Maximum date must be at least minimum date.');
 if(isset($v['options'])) { $options=array_values(array_filter(array_map('trim',preg_split('/\R/',$v['options'])),fn($x)=>$x!=='')); if(count($options)<2 || count($options)>50 || count(array_unique($options))!==count($options)) self::fail('config.options','Provide 2–50 unique options.'); foreach($options as $o) if(mb_strlen($o)>150) self::fail('config.options','Option too long.'); $v['options']=implode("\n",$options); }
 return array_filter($v,fn($x)=>$x!==null && $x!=='');
 }
 public static function answer(string $type,array $config,mixed $value,bool $required=true): array {
 $c=self::config($type,$config);
 if($value===null || $value==='' || $value===[]) { if($required) self::fail('answer','Answer required.'); return ['value'=>null,'finding'=>false]; }
 $options=explode("\n",$c['options']??'');
 $valid=match($type){
 'pass_fail_na'=>in_array($value,($c['allow_na']??true)?['pass','fail','na']:['pass','fail'],true),
 'boolean'=>in_array($value,['yes','no'],true),
 'number'=>is_numeric($value)&&is_finite((float)$value),
 'text','textarea'=>is_string($value)&&mb_strlen($value)<=($c['max_length']??($type==='text'?255:5000)),
 'date'=>is_string($value)&&!validator(['v'=>$value],['v'=>'date_format:Y-m-d'])->fails(),
 'single_select'=>in_array($value,$options,true),
 'multiple_select'=>is_array($value)&&array_is_list($value)&&count($value)<=count($options)&&count(array_filter($value,fn($x)=>is_string($x)&&in_array($x,$options,true)))===count($value)&&count(array_unique($value))===count($value),
 'severity'=>in_array($value,['low','medium','high','critical'],true),
 'photo','signature'=>false,
 default=>false};
 if(!$valid) self::fail('answer','Invalid or unsupported answer.');
 $finding=match($type){'pass_fail_na'=>$value==='fail','boolean'=>isset($c['expected'])&&$value!==$c['expected'],'number'=>(isset($c['min'])&&(float)$value<(float)$c['min'])||(isset($c['max'])&&(float)$value>(float)$c['max']),'date'=>(isset($c['min_date'])&&$value<$c['min_date'])||(isset($c['max_date'])&&$value>$c['max_date']),default=>false};
 return ['value'=>$value,'finding'=>$finding];
 }
}
