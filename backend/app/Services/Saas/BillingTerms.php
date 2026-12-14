<?php

namespace App\Services\Saas;

use Carbon\CarbonImmutable;

final class BillingTerms
{
    public static function period(array $before, array $version, string $now): array
    {
        $now = CommercialRules::date($now);
        $s = $version['settings'];
        if (!in_array($before['state'], ['trial','active'], true) || $before['starts_at'] > $now
            || !in_array($s['billing_interval'], ['monthly','yearly'], true) || $s['price_minor'] <= 0
            || $before['revision'] >= 4294967295) CommercialRules::reject('invoice');
        $renew = $before['base_state'] === 'active' && $now < $before['ends_at'];
        if ($renew && $before['plan_version_id'] !== $version['id']) CommercialRules::reject('invoice','inspectra-ui.billing_cycle_change');
        $anchor = CarbonImmutable::parse($renew ? $before['ends_at'] : $now, 'UTC');
        $end = ($s['billing_interval'] === 'monthly' ? $anchor->addMonthNoOverflow() : $anchor->addYearNoOverflow())->format(CommercialRules::FORMAT);
        CommercialRules::window($renew ? $before['starts_at'] : $now,$end,$end);
        return array_replace($before, [
            'plan_version_id'=>$version['id'], 'state'=>'active', 'base_state'=>'active', 'source'=>'manual_payment',
            'starts_at'=>$renew ? $before['starts_at'] : $now, 'ends_at'=>$end, 'grace_ends_at'=>$end,
            'revision'=>$before['revision']+1,
        ]);
    }

    public static function reference(mixed $value): string
    {
        if (!is_string($value) || !preg_match('/\A[A-Za-z0-9._\/-]{3,80}\z/', trim($value))) CommercialRules::reject('reference');
        return strtoupper(trim($value));
    }

    public static function amount(int $minor, string $currency): string
    {
        // Catalog uses currency minor units, not whole currency units.
        return $currency === 'JPY' ? 'JPY '.number_format($minor,0,'.',',')
            : $currency.' '.number_format(intdiv($minor,100),0,'.',',').'.'.str_pad((string)($minor%100),2,'0',STR_PAD_LEFT);
    }
}
