<?php
namespace App\Services\Field;
use Illuminate\Validation\ValidationException;

/** Server-owned UTC stamp; re-encode and strip all image metadata. */
final class FieldPhoto
{
    public const MAX_BYTES=100000;
    private function invalid(): never {throw ValidationException::withMessages(['evidence'=>__('field.invalid_photo')]);}
    public function encode(string $data): array {
        if(strlen($data)>133400 || !preg_match('~\Adata:image/(?:jpeg|png|webp);base64,([A-Za-z0-9+/=]+)\z~',$data,$m))$this->invalid();
        $raw=base64_decode($m[1],true);
        if($raw===false || strlen($raw)>self::MAX_BYTES || strlen($raw)<12)$this->invalid();
        $info=@getimagesizefromstring($raw);
        if(!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$info[0]<1||$info[1]<1||$info[0]*$info[1]>4000000)$this->invalid();
        $src=@imagecreatefromstring($raw);
        if(!$src)$this->invalid();
        $stamp=now('UTC')->format('Y-m-d H:i:s').' UTC';
        foreach([640,480,360,240] as $size){
            $scale=min(1,$size/max($info[0],$info[1]));$w=max(1,(int)round($info[0]*$scale));$h=max(1,(int)round($info[1]*$scale));
            $canvas=imagecreatetruecolor(max(220,$w),$h+22);
            if(!$canvas)$this->invalid();
            imagefill($canvas,0,0,imagecolorallocate($canvas,22,36,55));
            imagecopyresampled($canvas,$src,0,0,0,0,$w,$h,$info[0],$info[1]);
            imagestring($canvas,4,4,$h+4,$stamp,imagecolorallocate($canvas,255,255,255));
            foreach([80,65,50,35] as $quality){
                ob_start();imagejpeg($canvas,null,$quality);$bytes=ob_get_clean();
                if(is_string($bytes)&&strlen($bytes)>0&&strlen($bytes)<=self::MAX_BYTES){
                    return ['kind'=>'photo','mime'=>'image/jpeg','data'=>base64_encode($bytes),'sha256'=>hash('sha256',$bytes),
                        'source_hash'=>hash('sha256',$raw),'bytes'=>strlen($bytes),'width'=>imagesx($canvas),'height'=>imagesy($canvas),
                        'inspector_id'=>(int)auth()->id(),'received_at'=>now('UTC')->toIso8601String()];
                }
            }
        }
        $this->invalid();
    }
}
