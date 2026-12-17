<?php
namespace App\Services;

/** Retained source only for historical regression coverage; never enabled in production. */
final class LegacyInspectionModules {
    public static function available(): bool {
        return app()->environment('testing') && config('inspectra-workflow.legacy_test',false)===true;
    }
    public static function guard(): void { abort_unless(self::available(),404); }
}
