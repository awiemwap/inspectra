<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantContext;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolvePanelTenant
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $context = app(TenantContext::class);

        $context->clear();

        try {
            $tenant = Filament::getTenant();
            $user = Filament::auth()->user();

            abort_unless(
                $tenant instanceof Tenant &&
                $user instanceof User,
                403
            );

            $context->activate(
                $user,
                (string) $tenant->getKey()
            );

            app(\App\Services\Saas\CommercialGate::class)->authorize(null, 'read');

            if ($panel = Filament::getCurrentPanel()) {
                \App\Support\Ui\PanelTheme::applyTenant($panel);
            }

            $response = $next($request);

            // Persistent middleware uses a cloned request.
            // Preserve context for the subsequent Livewire action.
            if ($request === app('request')) {
                $context->clear();
            }

            return $response;

        } catch (\Throwable $exception) {
            $context->clear();

            throw $exception;
        }
    }
}
