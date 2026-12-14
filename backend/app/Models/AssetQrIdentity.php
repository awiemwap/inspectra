<?php
namespace App\Models;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssetQrIdentity extends Model {
    use HasUlids, BelongsToTenant;
    protected $guarded = ['*'];
    protected $casts = ['revoked_at'=>'datetime','public_enabled'=>'boolean','public_results_enabled'=>'boolean'];
    protected $hidden = ['token'];
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
}
