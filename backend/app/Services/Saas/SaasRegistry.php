<?php

namespace App\Services\Saas;

use Illuminate\Validation\ValidationException;
use LogicException;

/** Code-owned capabilities. Definitions are not executable tenant config. */
final class SaasRegistry
{
    public const VERSION = 1;
    public const MAX_LIMIT = 9_000_000_000_000_000; // JS-safe integer, technical ceiling only.
    public const MAX_PRICE = 1_000_000_000_000;
    public const CURRENCIES = ['IDR', 'USD', 'SGD', 'MYR', 'EUR', 'GBP', 'AUD', 'JPY'];
    public const INTERVALS = ['monthly', 'yearly', 'trial'];

    public const FEATURES = [
        'dashboard.basic' => ['label' => 'inspectra-ui.saas_f_dashboard_basic', 'depends' => []],
        'dashboard.advanced' => ['label' => 'inspectra-ui.saas_f_dashboard_advanced', 'depends' => ['dashboard.basic']],
        'reports.csv' => ['label' => 'inspectra-ui.saas_f_reports_csv', 'depends' => []],
        'reports.xlsx' => ['label' => 'inspectra-ui.saas_f_reports_xlsx', 'depends' => ['dashboard.advanced']],
        'reports.pdf' => ['label' => 'inspectra-ui.saas_f_reports_pdf', 'depends' => ['dashboard.advanced']],
        'assets.core' => ['label' => 'inspectra-ui.saas_f_assets_core', 'depends' => []],
        'inspections.templates' => ['label' => 'inspectra-ui.saas_f_inspections_templates', 'depends' => ['assets.core']],
        'inspections.scheduling' => ['label' => 'inspectra-ui.saas_f_inspections_scheduling', 'depends' => ['inspections.templates']],
        'inspections.execute' => ['label' => 'inspectra-ui.saas_f_inspections_execute', 'depends' => ['inspections.templates']],
        'inspections.qr' => ['label' => 'inspectra-ui.saas_f_inspections_qr', 'depends' => ['assets.core']],
        'inspections.geofence' => ['label' => 'inspectra-ui.saas_f_inspections_geofence', 'depends' => ['inspections.execute']],
        'findings.risk' => ['label' => 'inspectra-ui.saas_f_findings_risk', 'depends' => ['inspections.execute']],
        'findings.corrective' => ['label' => 'inspectra-ui.saas_f_findings_corrective', 'depends' => ['inspections.execute']],
        'work_orders.core' => ['label' => 'inspectra-ui.saas_f_work_orders_core', 'depends' => ['findings.corrective']],
        'work_orders.sla' => ['label' => 'inspectra-ui.saas_f_work_orders_sla', 'depends' => ['work_orders.core']],
        'branding.custom' => ['label' => 'inspectra-ui.saas_f_branding_custom', 'depends' => []],
        'branding.remove_attribution' => ['label' => 'inspectra-ui.saas_f_branding_remove', 'depends' => ['branding.custom']],
        'api.external' => ['label' => 'inspectra-ui.saas_f_api_external', 'depends' => []],
    ];

    public const QUOTAS = [
        'users.max' => 'inspectra-ui.saas_q_users',
        'locations.max' => 'inspectra-ui.saas_q_locations',
        'assets.max' => 'inspectra-ui.saas_q_assets',
        'templates.max' => 'inspectra-ui.saas_q_templates',
        'storage.bytes' => 'inspectra-ui.saas_q_storage',
    ];

    /** Separate pure definition guard so malformed or cyclic code definitions fail closed. */
    public static function assertGraph(array $features): void
    {
        $visited = [];
        $visiting = [];
        $visit = function (string $key) use (&$visit, &$visited, &$visiting, $features): void {
            if (isset($visiting[$key]) || !isset($features[$key]) || !is_array($features[$key]['depends'] ?? null)
                || !array_is_list($features[$key]['depends'])) {
                throw new LogicException('Invalid feature dependency registry.');
            }
            if (isset($visited[$key])) {
                return;
            }
            $visiting[$key] = true;
            $deps = $features[$key]['depends'];
            foreach ($deps as $dependency) {
                if (!is_string($dependency)) {
                    throw new LogicException('Invalid feature dependency registry.');
                }
                $visit($dependency);
            }
            unset($visiting[$key]);
            $visited[$key] = true;
        };
        foreach (array_keys($features) as $key) {
            if (!is_string($key) || !preg_match('/\A[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*\z/', $key)) {
                throw new LogicException('Invalid feature key.');
            }
            $visit($key);
        }
    }

    /** UI form uses rows so literal dot keys never go through Livewire dot notation. */
    public function blank(mixed $name): array
    {
        self::assertGraph(self::FEATURES);

        return [
            'name' => $name,
            'description' => '',
            'currency' => 'IDR',
            'billing_interval' => 'monthly',
            'price_minor' => null,
            'features' => array_map(fn ($key) => ['key' => $key, 'enabled' => false], array_keys(self::FEATURES)),
            'quotas' => array_map(fn ($key) => ['key' => $key, 'mode' => 'limited', 'limit' => 0], array_keys(self::QUOTAS)),
        ];
    }

    private function reject(string $key = 'draft', string $message = 'inspectra-ui.saas_invalid'): never
    {
        throw ValidationException::withMessages([$key => __($message)]);
    }

    private function exactKeys(array $input, array $allowed): bool
    {
        return count($input) === count($allowed) && !array_diff(array_keys($input), $allowed);
    }

    public function text(mixed $value, int $max, string $field, bool $required = true): string
    {
        if (!is_string($value) || strlen($value) > $max * 4 || !mb_check_encoding($value, 'UTF-8')) {
            $this->reject($field);
        }
        $value = trim($value);
        if (($required && $value === '') || mb_strlen($value, 'UTF-8') > $max
            || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value)) {
            $this->reject($field);
        }

        return $value;
    }

    public function reason(mixed $value): string
    {
        return $this->text($value, 250, 'reason');
    }

    public function slug(mixed $value): string
    {
        if (!is_string($value) || strlen($value) > 80
            || !preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $value)) {
            $this->reject('newSlug');
        }

        return $value;
    }

    private function integer(mixed $value, int $max, string $field): int
    {
        if (is_string($value) && preg_match('/\A(?:0|[1-9][0-9]{0,15})\z/', $value)) {
            $value = (int) $value;
        }
        if (!is_int($value) || $value < 0 || $value > $max) {
            $this->reject($field);
        }

        return $value;
    }

    /** Validate complete untrusted draft and canonicalize every entry. */
    public function normalize(array $input, bool $publishing = false): array
    {
        self::assertGraph(self::FEATURES);
        if (!$this->exactKeys($input, ['name', 'description', 'currency', 'billing_interval', 'price_minor', 'features', 'quotas'])) {
            $this->reject();
        }

        $name = $this->text($input['name'], 120, 'draft.name');
        $description = $this->text($input['description'] ?? '', 1000, 'draft.description', false);
        $currency = $input['currency'];
        $interval = $input['billing_interval'];
        if (!is_string($currency) || !in_array($currency, self::CURRENCIES, true)
            || !is_string($interval) || !in_array($interval, self::INTERVALS, true)) {
            $this->reject('draft');
        }

        $price = $input['price_minor'];
        if ($price === '' || $price === null) {
            if ($publishing) {
                $this->reject('draft.price_minor', 'inspectra-ui.saas_price_required');
            }
            $price = null;
        } else {
            $price = $this->integer($price, self::MAX_PRICE, 'draft.price_minor');
            if ($interval === 'trial' && $price !== 0) {
                $this->reject('draft.price_minor', 'inspectra-ui.saas_trial_zero');
            }
        }

        $flags = [];
        if (!is_array($input['features']) || !array_is_list($input['features']) || count($input['features']) !== count(self::FEATURES)) {
            $this->reject('draft.features');
        }
        foreach ($input['features'] as $row) {
            if (!is_array($row) || !$this->exactKeys($row, ['key', 'enabled'])
                || !is_string($row['key']) || !array_key_exists($row['key'], self::FEATURES)
                || array_key_exists($row['key'], $flags) || !is_bool($row['enabled'])) {
                $this->reject('draft.features');
            }
            $flags[$row['key']] = $row['enabled'];
        }
        $flags = array_replace(array_fill_keys(array_keys(self::FEATURES), false), $flags);
        // Draft can be incrementally edited; publication requires a coherent graph.
        if ($publishing) {
            foreach (self::FEATURES as $key => $definition) {
                if (!$flags[$key]) {
                    continue;
                }
                foreach ($definition['depends'] as $dependency) {
                    if (!$flags[$dependency]) {
                        throw ValidationException::withMessages(['draft.features' => __('inspectra-ui.saas_dependency', [
                            'feature' => __($definition['label']),
                            'required' => __(self::FEATURES[$dependency]['label']),
                        ])]);
                    }
                }
            }
        }

        $quotas = [];
        if (!is_array($input['quotas']) || !array_is_list($input['quotas']) || count($input['quotas']) !== count(self::QUOTAS)) {
            $this->reject('draft.quotas');
        }
        foreach ($input['quotas'] as $row) {
            if (!is_array($row) || !$this->exactKeys($row, ['key', 'mode', 'limit'])
                || !is_string($row['key']) || !array_key_exists($row['key'], self::QUOTAS)
                || array_key_exists($row['key'], $quotas) || !in_array($row['mode'], ['limited', 'unlimited'], true)) {
                $this->reject('draft.quotas');
            }
            $limit = $row['limit'];
            if ($row['mode'] === 'unlimited') {
                if ($limit !== null && $limit !== '') {
                    $this->reject('draft.quotas', 'inspectra-ui.saas_unlimited_clear');
                }
                $limit = null;
            } else {
                $limit = $this->integer($limit, self::MAX_LIMIT, 'draft.quotas');
            }
            $quotas[$row['key']] = ['mode' => $row['mode'], 'limit' => $limit];
        }
        $quotas = array_replace(array_fill_keys(array_keys(self::QUOTAS), null), $quotas);

        return [
            'name' => $name, 'description' => $description,
            'currency' => $currency, 'billing_interval' => $interval, 'price_minor' => $price,
            'feature_flags' => $flags, 'quota_limits' => $quotas,
        ];
    }

    /** Convert persisted canonical snapshot back to the same guarded editor shape. */
    public function editor(array $settings): array
    {
        $features = [];
        foreach ($settings['feature_flags'] as $key => $enabled) {
            $features[] = ['key' => $key, 'enabled' => $enabled];
        }
        $quotas = [];
        foreach ($settings['quota_limits'] as $key => $quota) {
            $quotas[] = ['key' => $key] + $quota;
        }

        return [
            'name' => $settings['name'], 'description' => $settings['description'],
            'currency' => $settings['currency'], 'billing_interval' => $settings['billing_interval'],
            'price_minor' => $settings['price_minor'], 'features' => $features, 'quotas' => $quotas,
        ];
    }
}
