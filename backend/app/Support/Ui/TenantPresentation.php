<?php
namespace App\Support\Ui;

use App\Models\{Tenant,User};
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Filament\Panel;

/** No static, session or cross-request cache. Resolve only after tenant middleware. */
final class TenantPresentation
{
    public function platform(): array
    {
        return ['theme'=>app(ThemeResolver::class)->platform(), 'tenant'=>null,
            'name'=>'INSPECTRA','tagline'=>'','logo'=>null,'favicon'=>null,'hide'=>false];
    }

    public function forPanel(Panel $panel): array
    {
        if ($panel->getId() !== 'app') return $this->platform();
        $tenant = Filament::getTenant();
        if (!$tenant instanceof Tenant) return $this->platform();
        return $this->forTenant((string) $tenant->getKey());
    }

    public function forTenant(string $id): array
    {
        abort_unless(auth()->user() instanceof User && app(TenantContext::class)->id() === $id, 403);
        $gate = app(\App\Services\Saas\CommercialGate::class);
        if (!$gate->allows('branding.custom', 'read')) return array_replace($this->platform(), ['tenant'=>$id]);
        $resolved = app(TenantBrandingSettings::class)->resolved();
        $theme = app(UserPreferences::class)->effectiveTheme($resolved);
        $theme['tokens']['primary'] = $resolved['primary_color'];
        $brand = $resolved['branding'];
        $assets = app(TenantBrandingAssets::class);
        $urls = ['logo'=>null,'favicon'=>null];
        foreach (array_keys($urls) as $kind) {
            if (!$assets->allowed($kind)) continue;
            $snapshot = $assets->read($kind);
            if ($snapshot['metadata'] === null) continue;
            // Delivery independently reauthorizes and verifies integrity.
            if ($assets->image($kind) === null) continue;
            $urls[$kind] = route('inspectra.branding.asset', ['tenant'=>$id,'kind'=>$kind,'v'=>$snapshot['revision']]);
        }
        return ['theme'=>$theme,'tenant'=>$id,'name'=>$brand['brand_name']??'INSPECTRA',
            'tagline'=>$brand['tagline']??'', 'logo'=>$urls['logo'],'favicon'=>$urls['favicon'],
            'hide'=>($brand['hide_powered_by']??false)===true && $gate->allows('branding.remove_attribution', 'read')];
    }
}
