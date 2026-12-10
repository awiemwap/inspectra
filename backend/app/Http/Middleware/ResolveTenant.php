<?php
namespace App\Http\Middleware;
use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
final class ResolveTenant {
    public function handle(Request $request, Closure $next): Response {
        $context = app(TenantContext::class);
        $context->clear();
        try {
            $user = $request->user();
            $tenant = $request->route('tenant');
            abort_unless($user instanceof User, 401);
            abort_unless(is_string($tenant) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/iD', $tenant), 403);
            $context->activate($user, $tenant);
            return $next($request);
        } finally { $context->clear(); }
    }
}
