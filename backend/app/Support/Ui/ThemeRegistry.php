<?php
namespace App\Support\Ui;

final class ThemeRegistry
{
    public function resolve(?string $key = null): array
    {
        $themes = config('inspectra-ui.themes');
        $default = config('inspectra-ui.default_theme');
        $key = isset($themes[$key ?? '']) ? $key : $default;
        return ['key' => $key, ...$themes[$key]];
    }
}
