<?php
namespace App\Services;
final class GeofenceDistance {
 public function meters(float $lat1,float $lon1,float $lat2,float $lon2): float {
  foreach([[$lat1,90],[$lat2,90],[$lon1,180],[$lon2,180]] as [$v,$max]) if(!is_finite($v)||abs($v)>$max) throw new \InvalidArgumentException('Invalid coordinate.');
  $a=sin(deg2rad($lat2-$lat1)/2)**2+cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin(deg2rad($lon2-$lon1)/2)**2;
  return 6371008.8*2*asin(sqrt(max(0,min(1,$a))));
 }
}
