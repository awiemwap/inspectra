<?php
namespace App\Services;
use App\Models\{Asset,LocationGeofence};
use App\Tenancy\{TenantContext,TenantPermissions};
final class GeofenceResolver {
 public function resolve(string $assetId): ?LocationGeofence {
  app(TenantPermissions::class)->authorize('assets.view');
  $asset=Asset::query()->with('area.floor.building.site')->findOrFail($assetId);
  $area=$asset->area; $building=$area->floor->building; $site=$building->site;
  foreach(['asset_id'=>$asset->id,'area_id'=>$area->id,'building_id'=>$building->id,'site_id'=>$site->id] as $column=>$id) {
   $g=LocationGeofence::query()->where($column,$id)->where('is_active',true)->first(); if($g) return $g;
  }
  return null;
 }
}
