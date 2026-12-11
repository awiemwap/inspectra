<?php
// Run from repository root: php install-theme.php
$root = __DIR__ . '/backend/';
$patches = [
 'vite.config.js' => ["'resources/js/app.js'", "'resources/js/app.js', 'resources/css/filament/inspectra.css'"],
 'app/Providers/Filament/TenantPanelProvider.php' => ["->brandName('INSPECTRA')", "->brandName('INSPECTRA')->viteTheme('resources/css/filament/inspectra.css')"],
 'app/Providers/Filament/AdminPanelProvider.php' => ["->path('admin')", "->path('admin')->viteTheme('resources/css/filament/inspectra.css')"],
];
$changes = [];
foreach ($patches as $file => [$old, $new]) {
    $path = $root . $file;
    $source = file_get_contents($path);
    if ($source === false) { throw new RuntimeException("Cannot read $file"); }
    if (str_contains($source, $new)) { continue; }
    if (str_contains($source, 'resources/css/filament/inspectra.css') || ($file !== 'vite.config.js' && str_contains($source, '->viteTheme(')) || substr_count($source, $old) !== 1) {
        throw new RuntimeException("Unexpected configuration in $file; review manually.");
    }
    $changes[$path] = str_replace($old, $new, $source);
}
foreach ($changes as $path => $source) {
    if (file_put_contents($path, $source) === false) { throw new RuntimeException("Cannot write $path"); }
    echo "Updated $path\n";
}
echo "Theme configuration ready. Run npm build in backend.\n";
