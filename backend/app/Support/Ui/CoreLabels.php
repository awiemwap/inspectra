<?php
namespace App\Support\Ui;
final class CoreLabels {
    public static function status(mixed $state): string {
        $value = $state instanceof \BackedEnum ? $state->value : (string) $state;
        return in_array($value, ['active','inactive','suspended','owner','admin','supervisor','inspector','viewer'], true) ? TranslationMonitor::translate('core.'.$value) : $value;
    }
    public static function options(array $cases): array {
        $options = [];
        foreach ($cases as $case) $options[$case->value] = self::status($case);
        return $options;
    }
}
