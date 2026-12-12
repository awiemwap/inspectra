<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Tenancy\TenantContext;
use App\Support\Ui\TenantBrandingAssets;
use Illuminate\Http\Request;
final class BrandingAssetController {
 public function __invoke(Request $request,string $tenant,string $kind,TenantBrandingAssets $assets) {
  $user=$request->user();abort_unless($user instanceof User,403);$context=app(TenantContext::class);$context->clear();
  try{$context->activate($user,$tenant);$bytes=$assets->image($kind);if($bytes===null){$im=imagecreatetruecolor(64,64);imagefill($im,0,0,imagecolorallocate($im,29,78,216));$white=imagecolorallocate($im,255,255,255);imagestring($im,5,27,24,'I',$white);ob_start();try{imagepng($im);$bytes=ob_get_contents();}finally{ob_end_clean();}}return response($bytes,200,['Content-Type'=>'image/png','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);}finally{$context->clear();}
 }
}
