<?php
namespace App\Models\Concerns;
use App\Tenancy\{TenantContext, TenantScope};
use Illuminate\Auth\Access\AuthorizationException;
trait BelongsToTenant {
    protected static function bootBelongsToTenant(): void {
        static::addGlobalScope(new TenantScope());
        static::saving(function ($model) {
            $id = app(TenantContext::class)->id();
            if ($model->exists && (string) $model->getRawOriginal('tenant_id') !== $id) { throw new AuthorizationException('Cross-tenant write denied.'); }
            if ($model->tenant_id !== null && (string) $model->tenant_id !== $id) { throw new AuthorizationException('Cross-tenant write denied.'); }
            $model->tenant_id = $id;
        });
        static::deleting(function ($model) {
            if ((string) $model->getRawOriginal('tenant_id') !== app(TenantContext::class)->id()) { throw new AuthorizationException('Cross-tenant delete denied.'); }
        });
    }
}
