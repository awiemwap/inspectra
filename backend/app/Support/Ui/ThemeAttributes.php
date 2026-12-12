<?php
namespace App\Support\Ui;

/** Only code-owned identifiers are emitted; no request or tenant payload is read. */
final class ThemeAttributes
{
    public static function classes(array $resolved): array
    {
        $result = [];
        foreach (['theme'=>ThemeRegistry::THEMES,'layout'=>ThemeRegistry::LAYOUTS,'density'=>ThemeRegistry::DENSITIES,'appearance'=>ThemeRegistry::APPEARANCES] as $field=>$allowed) {
            $value = $resolved[$field] ?? null;
            $fallback = ['theme'=>'corporate','layout'=>'sidebar','density'=>'standard','appearance'=>'system'][$field];
            $result[] = 'inspectra-'.$field.'-'.(is_string($value) && in_array($value,$allowed,true) ? $value : $fallback);
        }
        return $result;
    }
}
