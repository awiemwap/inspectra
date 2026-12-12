<?php
namespace App\Http\Middleware;
use App\Support\Ui\LocaleRegistry;
use Closure;
use Illuminate\Http\Request;
final class ResolveLocale {
    public function handle(Request $request, Closure $next): mixed {
        $registry = app(LocaleRegistry::class);
        $user = $request->user();
        $locale = $user && $request->hasSession() ? $request->session()->get($registry->sessionKey((string) $user->getAuthIdentifier())) : null;
        if ($user instanceof \App\Models\User && $user->exists && \Illuminate\Support\Facades\Schema::hasTable('user_ui_preferences')) {
            $locale = app(\App\Support\Ui\UserPreferences::class)->locale();
        }
        $previous = app()->getLocale();
        $fallback = app('translator')->getFallback();
        app()->setLocale($registry->resolve($locale));
        app('translator')->setFallback(LocaleRegistry::DEFAULT);
        try { return $next($request); }
        finally { app()->setLocale($previous); app('translator')->setFallback($fallback); }
    }
}
