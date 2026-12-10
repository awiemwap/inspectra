<?php
namespace App\Providers;
use App\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;
final class TenancyServiceProvider extends ServiceProvider {
    public function register(): void { $this->app->scoped(TenantContext::class); }
}
