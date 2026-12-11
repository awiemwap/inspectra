<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
final class CorrectiveFinding extends Model {
 use HasUlids,BelongsToTenant;
 protected $guarded=['*'];
 protected function casts(): array {return ['opened_at'=>'immutable_datetime'];}
 protected static function booted(): void {
  static::saving(fn()=>abort(403));static::deleting(fn()=>abort(403));
 }
}
