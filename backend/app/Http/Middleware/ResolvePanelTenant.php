<?php
namespace App\Http\Middleware;
use App\Models\{Tenant, User};
use App\Tenancy\TenantContext;
use Filament\Facades\Filament;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
final class ResolvePanelTenant {
    public function handle(Request $request, Closure $next): Response {
        $context = app(TenantContext::class);
        $context->clear();
        try {
            $tenant = Filament::getTenant();
            $user = Filament::auth()->user();
            abort_unless($tenant instanceof Tenant && $user instanceof User, 403);
            $context->activate($user, (string) $tenant->getKey());
            return $next($request);
        } finally { $context->clear(); }
    }
}
