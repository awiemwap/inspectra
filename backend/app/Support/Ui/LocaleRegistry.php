<?php
namespace App\Support\Ui;
final class LocaleRegistry {
    public const DEFAULT = 'en';
    public function supports(mixed $locale): bool {
        return is_string($locale) && in_array($locale, ['en', 'id'], true) && in_array($locale, config('inspectra-ui.locales', []), true);
    }
    public function resolve(mixed $locale): string { return $this->supports($locale) ? $locale : self::DEFAULT; }
    public function sessionKey(string $userId): string { return 'inspectra.locale.user.' . $userId; }
}
