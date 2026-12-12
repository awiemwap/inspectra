<?php
namespace App\Support\Ui;

final class VendorLocalizationAudit
{
    public const PACKAGES = ['actions','filament','forms','infolists','notifications','query-builder','schemas','support','tables','widgets'];

    public static function flatten(array $catalog, string $prefix = ''): array
    {
        $result = [];
        foreach ($catalog as $key => $value) {
            $path = $prefix.$key;
            if (is_array($value)) $result += self::flatten($value, $path.'.');
            else $result[$path] = $value;
        }
        return $result;
    }

    public static function placeholders(string $text): array
    {
        preg_match_all('/(?<![\w:]):[A-Za-z_][A-Za-z0-9_]*/', $text, $matches);
        $tokens = array_values(array_unique($matches[0]));
        sort($tokens);
        return $tokens;
    }

    public static function compare(array $english, array $indonesian, string $source): array
    {
        $errors = [];
        $id = self::flatten($indonesian);
        foreach (self::flatten($english) as $key => $value) {
            if (!is_string($value)) continue;
            $translated = $id[$key] ?? null;
            if (!is_string($translated) || trim($translated) === '') $errors[] = "$source.$key: missing Indonesian translation";
            elseif (self::placeholders($value) !== self::placeholders($translated)) $errors[] = "$source.$key: placeholder mismatch";
        }
        return $errors;
    }

    public static function inspect(string $root, ?string $vendor = null, ?array $namespaces = null): array
    {
        $vendor ??= $root.'/vendor';
        $errors = []; $warnings = []; $keys = 0; $files = 0;
        $read = static fn(string $path): array => is_file($path) ? require $path : [];
        foreach (self::PACKAGES as $package) {
            $dir = "$vendor/filament/$package/resources/lang/en";
            if (!is_dir($dir)) { $errors[] = "Missing vendor catalog directory: $package"; continue; }
            $namespace = match ($package) {
                'filament' => 'filament-panels',
                'support' => 'filament',
                default => 'filament-'.$package,
            };
            if ($namespaces !== null) {
                $expected = realpath(dirname($dir));
                $matches = array_keys(array_filter($namespaces, static fn($path) => $expected !== false && realpath($path) === $expected));
                if (count($matches) !== 1) { $errors[] = "Missing or ambiguous runtime namespace: $package"; continue; }
                $namespace = $matches[0];
            }
            $count = 0;
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if (!$file->isFile() || $file->getExtension() !== 'php') continue;
                $relative = str_replace('\\','/',substr($file->getPathname(),strlen($dir)+1));
                $en = $read($file->getPathname());
                $id = array_replace_recursive($read(dirname($dir).'/id/'.$relative), $read("$root/lang/vendor/$namespace/id/$relative"));
                $source = $namespace.'::'.substr($relative,0,-4);
                $errors = array_merge($errors,self::compare($en,$id,$source));
                foreach (array_diff_key(self::flatten($id),self::flatten($en)) as $key => $unused) $warnings[] = "$source.$key: extra Indonesian key";
                $keys += count(self::flatten($en)); $files++; $count++;
            }
            if (!$count) $errors[] = "Empty vendor catalog directory: $package";
        }
        $path = "$vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php";
        if (!is_file($path)) $errors[] = 'Missing Laravel English validation catalog';
        else {
            $en = $read($path); $id = $read("$root/lang/id/validation.php");
            unset($en['custom'],$en['attributes'],$id['custom'],$id['attributes']);
            $errors = array_merge($errors,self::compare($en,$id,'validation'));
            $keys += count(self::flatten($en)); $files++;
        }
        return compact('errors','warnings','keys','files');
    }
}
