<?php
namespace App\Support\Ui;

/** Pure resolution: callers must supply already-authorized tenant/user settings.
 * No request, session, database or shared mutable state is consulted here.
 */
final class ThemeResolver
{
    public function __construct(private ThemeRegistry $registry) {}

    public function resolve(array $platform = [], array $tenant = [], array $user = [], array $allowedUserFields = []): array
    {
        $fields = [
            'theme'=>ThemeRegistry::THEMES, 'layout'=>ThemeRegistry::LAYOUTS,
            'appearance'=>ThemeRegistry::APPEARANCES, 'density'=>ThemeRegistry::DENSITIES,
        ];
        $result = ['theme'=>'corporate','layout'=>'sidebar','appearance'=>'system'];
        foreach ([$platform, $tenant, array_intersect_key($user, array_fill_keys(array_filter($allowedUserFields, 'is_string'), true))] as $layer) {
            foreach ($fields as $field=>$allowed) {
                $value = $layer[$field] ?? null;
                if (is_string($value) && in_array($value, $allowed, true)) $result[$field] = $value;
            }
        }
        $tokens = $this->registry->resolve($result['theme']);
        $result['density'] ??= $tokens['density'];
        $tokens['spacing'] = match ($result['density']) {
            'compact'=>'0.625rem', 'comfortable'=>'1.25rem', default=>'1rem',
        };
        $tokens['density'] = $result['density'];
        return [...$result, 'tokens'=>$tokens];
    }

    public function platform(bool $persisted = true): array
    {
        return $this->platformFromSettings($persisted ? app(PlatformThemeSettings::class)->read()['settings'] : []);
    }

    public function platformFromSettings(array $stored): array
    {
        $settings = config('inspectra-ui.platform', []);
        $settings = is_array($settings) ? $settings : [];
        $settings['theme'] ??= config('inspectra-ui.default_theme');
        return $this->resolve($settings, $stored);
    }
}
