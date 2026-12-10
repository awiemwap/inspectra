<?php
namespace App\Services;
use App\Models\{Asset,InspectionAssignment};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Database\Eloquent\Collection;
final class InspectionAssignmentResolver {
 public function forAsset(Asset $asset): Collection {
 app(TenantPermissions::class)->authorize('assets.view');
 app(TenantPermissions::class)->authorize('templates.view');
 abort_unless($asset->tenant_id===app(TenantContext::class)->id(),403);
 $fresh=Asset::query()->findOrFail($asset->id);
 if(!$fresh->is_active) return new Collection();
 return InspectionAssignment::query()->where('asset_type_id',$fresh->asset_type_id)->where('is_active',true)->whereHas('assetType',fn($q)=>$q->where('is_active',true))->whereHas('version',fn($q)=>$q->where('status','published'))->with('version')->get();
 }
}
