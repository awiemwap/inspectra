<?php
$root = __DIR__ . '/backend/app/Providers/Filament/';
$changes = [];
foreach (['TenantPanelProvider.php', 'AdminPanelProvider.php'] as $file) {
    $path = $root . $file;
    $source = file_get_contents($path);
    if ($source === false) throw new RuntimeException("Cannot read $file");
    $anchor = "->viteTheme('resources/css/filament/inspectra.css')";
    $addition = $anchor . "\n            ->middleware([\\App\\Http\\Middleware\\ResolveLocale::class], isPersistent: true)\n            ->userMenuItems(\\App\\Support\\Ui\\LocaleMenu::items())";
    if (str_contains($source, '->middleware([\\App\\Http\\Middleware\\ResolveLocale::class], isPersistent: true)') && str_contains($source, '->userMenuItems(\\App\\Support\\Ui\\LocaleMenu::items())')) continue;
    if (substr_count($source, $anchor) !== 1 || str_contains($source, '->userMenuItems(') || str_contains($source, 'ResolveLocale::class')) throw new RuntimeException("Unexpected configuration in $file; merge manually.");
    // Register locale after the existing session middleware, not before it.
    $addition = "->middleware([\\App\\Http\\Middleware\\ResolveLocale::class], isPersistent: true)\n            ->userMenuItems(\\App\\Support\\Ui\\LocaleMenu::items())\n            ->authMiddleware(";
    if (substr_count($source, '->authMiddleware(') !== 1) throw new RuntimeException("Unexpected auth middleware in $file");
    $changes[$path] = str_replace('->authMiddleware(', $addition, $source);
}
foreach ($changes as $path => $source) { if (file_put_contents($path, $source) === false) throw new RuntimeException("Cannot write $path"); echo "Updated $path\n"; }
echo "Localization configuration ready.\n";
