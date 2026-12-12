<?php
namespace App\Support\Ui;

use Illuminate\Support\Facades\Log;

/** Never persist translation keys, replacements, request or tenant data. */
final class TranslationMonitor
{
    private array $seen = [];
    public function record(string $kind, string $key, string $locale): void
    {
        if (!config('inspectra-localization.monitor', false) || !in_array($locale, ['en','id'], true)) return;
        if (!in_array($kind, ['missing','fallback'], true)) return;
        $group = explode('.', $key, 2)[0];
        $group = in_array($group, LocalizationAudit::CATALOGS, true) ? $group : 'other';
        $bucket = "$kind:$locale:$group";
        if (isset($this->seen[$bucket]) || count($this->seen) >= 32) return;
        $this->seen[$bucket] = true;
        Log::notice('INSPECTRA translation coverage', compact('kind','locale','group'));
    }
    public static function translate(string $key, array $replace = []): string
    {
        $translator = app('translator');
        $locale = $translator->getLocale();
        if (config('inspectra-localization.monitor', false) && !$translator->hasForLocale($key, $locale) && $translator->has($key)) {
            app(self::class)->record('fallback', $key, $locale);
        }
        return $translator->get($key, $replace);
    }
}
