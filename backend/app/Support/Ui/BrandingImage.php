<?php
namespace App\Support\Ui;
use Illuminate\Validation\ValidationException;
final class BrandingImage {
 public static function invalid(): never {throw ValidationException::withMessages(['asset'=>__('inspectra-ui.brand_asset_invalid')]);}
 public function process(string $kind,string $bytes): array {
  if(!in_array($kind,['logo','favicon'],true))self::invalid();
  $logo=$kind==='logo';$limit=$logo?2048:512;
  if(strlen($bytes)<8||strlen($bytes)>($logo?2097152:524288))self::invalid();
  $info=@getimagesizefromstring($bytes);$mime=(new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
  if(!$info||!in_array($mime,['image/png','image/jpeg','image/webp'],true)||$mime!==($info['mime']??null)||$info[0]<1||$info[1]<1||$info[0]>$limit||$info[1]>$limit||$info[0]*$info[1]>$limit*$limit)self::invalid();
  $src=@imagecreatefromstring($bytes);if(!$src)self::invalid();
  $scale=min(1,($logo?800:64)/$info[0],($logo?400:64)/$info[1]);$w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
  $ow=$logo?$w:64;$oh=$logo?$h:64;$dst=imagecreatetruecolor($ow,$oh);if(!$dst)self::invalid();
  imagealphablending($dst,false);imagesavealpha($dst,true);imagefill($dst,0,0,imagecolorallocatealpha($dst,0,0,0,127));
  if(!imagecopyresampled($dst,$src,intdiv($ow-$w,2),intdiv($oh-$h,2),0,0,$w,$h,$info[0],$info[1]))self::invalid();
  ob_start();try{$ok=imagepng($dst,null,6);$png=ob_get_contents();}finally{ob_end_clean();}
  if(!$ok||!is_string($png)||strlen($png)>2097152)self::invalid();
  return ['bytes'=>$png,'width'=>$ow,'height'=>$oh,'size'=>strlen($png),'sha256'=>hash('sha256',$png),'mime'=>'image/png'];
 }
}
