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
            $locale = null;
            if ((string) auth()->id() === (string) $user->getAuthIdentifier() && \App\Models\User::query()->whereKey($user->getKey())->exists()) {
                $locale = app(\App\Support\Ui\UserPreferences::class)->locale();
            }
        }
        if (config('inspectra-preferences.allow_language') !== true) $locale = null;
        $previous = app()->getLocale();
        $fallback = app('translator')->getFallback();
        app()->setLocale($registry->resolve($locale));
        app('translator')->setFallback(LocaleRegistry::DEFAULT);
        try { return $next($request); }
        finally { app()->setLocale($previous); app('translator')->setFallback($fallback); }
    }
}
