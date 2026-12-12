<?php
namespace App\Support\Ui;

final class ThemeRegistry
{
    public const THEMES = ['corporate', 'minimalist', 'professional', 'compact'];
    public const LAYOUTS = ['sidebar', 'top'];
    public const APPEARANCES = ['light', 'dark', 'system'];
    public const DENSITIES = ['comfortable', 'standard', 'compact'];

    public function supports(mixed $key): bool
    {
        return is_string($key) && in_array($key, self::THEMES, true);
    }

    public function resolve(?string $key = null): array
    {
        $default = config('inspectra-ui.default_theme');
        $key = $this->supports($key) ? $key : ($this->supports($default) ? $default : 'corporate');
        // Tokens are code-owned, never accepted from a request or tenant payload.
        $tokens = match ($key) {
            'minimalist' => ['primary'=>'#0f766e','radius'=>'0.5rem','spacing'=>'1rem','density'=>'comfortable'],
            'professional' => ['primary'=>'#4338ca','radius'=>'0.75rem','spacing'=>'1rem','density'=>'standard'],
            'compact' => ['primary'=>'#334155','radius'=>'0.375rem','spacing'=>'0.625rem','density'=>'compact'],
            default => ['primary'=>'#1d4ed8','radius'=>'0.75rem','spacing'=>'1rem','density'=>'standard'],
        };
        return ['key'=>$key, ...$tokens, 'font'=>'inherit'];
    }

    public function options(): array
    {
        return [
            'corporate'=>__('inspectra-ui.theme_corporate'),
            'minimalist'=>__('inspectra-ui.theme_minimalist'),
            'professional'=>__('inspectra-ui.theme_professional'),
            'compact'=>__('inspectra-ui.theme_compact'),
        ];
    }
}
