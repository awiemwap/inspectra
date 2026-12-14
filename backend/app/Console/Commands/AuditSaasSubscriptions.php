<?php

namespace App\Console\Commands;

use App\Services\Saas\CommercialRules;
use App\Services\Saas\BillingTerms;
use App\Services\Saas\BillingService;
use App\Services\Saas\SubscriptionPolicy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only operator audit. Unmapped tenants are expected before cutover. */
final class AuditSaasSubscriptions extends Command
{
    protected $signature = 'inspectra:audit-saas-subscriptions';
    protected $description = 'Audit commercial assignments, grant validity and event chains (read-only)';

    private function canonical(mixed $v): mixed
    {
        if (!is_array($v)) return $v;
        if (!array_is_list($v)) ksort($v);
        return array_map(fn ($item) => $this->canonical($item), $v);
    }

    private function same(mixed $a, mixed $b): bool
    {
        return $this->canonical($a) === $this->canonical($b);
    }

    private function chain(array $snapshot, string $table, string $field, int $last, string $first, array $actions): bool
    {
        $prev = null;
        $revision = 0;
        foreach (DB::table($table)->where($field, $snapshot['id'])->orderBy('revision')->lazy(200) as $event) {
            $before = $event->before_snapshot === null ? null : json_decode($event->before_snapshot, true, 32, JSON_THROW_ON_ERROR);
            $after = json_decode($event->after_snapshot, true, 32, JSON_THROW_ON_ERROR);
            if (!is_array($after) || !$this->same($before, $prev) || $event->tenant_id !== $snapshot['tenant_id']
                || ($after['id'] ?? null) !== $snapshot['id'] || ($after['tenant_id'] ?? null) !== $snapshot['tenant_id']
                || (int) $event->revision !== $revision || trim($event->reason) === ''
                || ($revision === 0 ? $event->action !== $first : !in_array($event->action, $actions, true))) {
                return false;
            }
            if ($field === 'subscription_id') {
                if (($after['revision'] ?? null) !== $revision || !in_array($after['source'] ?? null, ['legacy_assignment','self_registration','manual_payment'], true)) return false;
                $historical = CommercialRules::subscriptionSnapshot((object) $after);
                app(SubscriptionPolicy::class)->validatePlan($historical, app(SubscriptionPolicy::class)->version($historical['plan_version_id']));
                if ($revision === 0 && ($historical['source'] === 'manual_payment' || $historical['state'] !== $historical['base_state'])) return false;
                if ($revision === 0 && $historical['source'] === 'self_registration' && !DB::table('tenant_memberships')->where('tenant_id',$historical['tenant_id'])->where('user_id',$event->actor_id)->exists()) return false;
                if ($revision > 0) {
                    if ($before['state'] === 'archived') return false;
                    $allowed = match ($event->action) {
                        'extend' => ['revision', 'ends_at', 'grace_ends_at'], 'switch' => ['revision', 'plan_version_id'],
                        'paid_activation' => ['revision','plan_version_id','state','base_state','source','starts_at','ends_at','grace_ends_at'],
                        default => ['revision', 'state'],
                    };
                    if (!$this->same(array_diff_key($before, array_flip($allowed)), array_diff_key($after, array_flip($allowed)))) return false;
                    $live = in_array($before['state'], ['trial', 'active'], true);
                    if (!(match ($event->action) {
                        'extend' => $before['source'] !== 'manual_payment' && $live && $after['ends_at'] >= $before['ends_at'] && $after['grace_ends_at'] >= $before['grace_ends_at']
                            && ($after['ends_at'] !== $before['ends_at'] || $after['grace_ends_at'] !== $before['grace_ends_at']),
                        'switch' => $before['source'] !== 'manual_payment' && $live && $after['plan_version_id'] !== $before['plan_version_id'],
                        'paid_activation' => $this->paidActivation($event,$before,$after),
                        'suspend' => $live && $after['state'] === 'suspended',
                        'resume' => $before['state'] === 'suspended' && $after['state'] === $before['base_state'],
                        'archive' => $after['state'] === 'archived' && ($before['state'] === 'suspended'
                            || CommercialRules::state('active', $before, CommercialRules::date($event->created_at)) === 'read_only'),
                        default => false,
                    })) return false;
                }
            } else {
                CommercialRules::grantSnapshot((object) $after);
                if ($revision === 0 && $after['revoked_at'] !== null) return false;
                if ($revision === 1 && ($before['revoked_at'] !== null || $after['revoked_at'] === null ||
                    !$this->same(array_diff_key($before, ['revoked_at' => 1]), array_diff_key($after, ['revoked_at' => 1])))) return false;
            }
            $prev = $after;
            $revision++;
        }
        return $revision === $last + 1 && $this->same($prev, $snapshot);
    }

    private function paidActivation(object $event,array $before,array $after): bool
    {
        if (!preg_match('/\APaid invoice ([0-7][0-9A-HJKMNP-TV-Za-hjkmnp-tv-z]{25})\z/', $event->reason,$m)) return false;
        $invoice=DB::table('billing_invoices')->where('tenant_id',$event->tenant_id)->where('id',$m[1])->first();
        $payment=DB::table('billing_verified_payments')->where('tenant_id',$event->tenant_id)->where('invoice_id',$m[1])->first();
        if (!$invoice || !$payment || $invoice->status !== 'paid' || (int)$invoice->subscription_id !== $before['id']
            || (int)$invoice->subscription_revision !== $before['revision'] || (int)$invoice->plan_version_id !== $after['plan_version_id']
            || (int)$payment->applied_revision !== $after['revision'] || (int)$payment->verified_by !== (int)$event->actor_id
            || $payment->verified_at !== $event->created_at || $payment->currency !== $invoice->currency
            || (int)$payment->amount_minor !== (int)$invoice->amount_minor) return false;
        $version=app(SubscriptionPolicy::class)->version($after['plan_version_id']);
        BillingService::validateQuote($invoice,$version);
        return $this->same(BillingTerms::period($before,$version,$event->created_at),$after);
    }

    public function handle(): int
    {
        foreach (['tenant_subscriptions', 'tenant_subscription_events', 'tenant_commercial_grants', 'tenant_commercial_grant_events'] as $table) {
            if (!Schema::hasTable($table)) {
                $this->error('Missing subscription schema.');
                return self::FAILURE;
            }
        }
        $errors = DB::table('tenant_subscriptions as s')->leftJoin('tenants as t', 't.id', '=', 's.tenant_id')->whereNull('t.id')->count();
        foreach ([
            ['tenant_subscription_events', 'subscription_id', 'tenant_subscriptions'],
            ['tenant_commercial_grants', 'subscription_id', 'tenant_subscriptions'],
            ['tenant_commercial_grant_events', 'grant_id', 'tenant_commercial_grants'],
        ] as [$child, $fk, $parent]) {
            $errors += DB::table($child.' as c')->leftJoin($parent.' as p', function ($join) use ($fk) {
                $join->on('c.'.$fk, '=', 'p.id')->on('c.tenant_id', '=', 'p.tenant_id');
            })->whereNull('p.id')->count();
            if ($child !== 'tenant_commercial_grants') {
                $errors += DB::table($child.' as c')->leftJoin('users as u', 'c.actor_id', '=', 'u.id')->whereNull('u.id')->count();
            }
        }
        $count = 0;
        foreach (DB::table('tenant_subscriptions')->orderBy('id')->lazyById(100) as $row) {
            $count++;
            try {
                $sub = CommercialRules::subscriptionSnapshot($row);
                $version = app(SubscriptionPolicy::class)->version($sub['plan_version_id']);
                app(SubscriptionPolicy::class)->validatePlan($sub, $version);
                if (!$this->chain($sub, 'tenant_subscription_events', 'subscription_id', $sub['revision'], 'assign', ['extend', 'switch', 'suspend', 'resume', 'archive', 'paid_activation'])) $errors++;
                // Per-tenant current state and future overlapping override windows.
                $grants = [];
                $now = CommercialRules::now();
                // Evaluate current and every future change boundary, including expiry/revocation and start.
                $boundaries = [$now => true];
                foreach (DB::table('tenant_commercial_grants')->where('tenant_id', $sub['tenant_id'])->orderBy('id')->lazy(200) as $g) {
                    $grant = CommercialRules::grantSnapshot($g);
                    if ($grant['subscription_id'] !== $sub['id']) $errors++;
                    if (!$this->chain($grant, 'tenant_commercial_grant_events', 'grant_id', $grant['revoked_at'] === null ? 0 : 1, 'create', ['revoke'])) $errors++;
                    if ($grant['ends_at'] <= $now || ($grant['revoked_at'] !== null && $grant['revoked_at'] <= $now)) continue;
                    $grants[] = $grant;
                    if (count($grants) > 250) { $errors++; break; }
                    foreach ([$grant['starts_at'], $grant['ends_at'], $grant['revoked_at']] as $boundary) {
                        if ($boundary !== null && $boundary > $now) $boundaries[$boundary] = true;
                    }
                }
                foreach (array_keys($boundaries) as $at) {
                    app(SubscriptionPolicy::class)->evaluate('active', $sub, $version, $grants, $at);
                }
            } catch (\Throwable $e) {
                $errors++;
            }
        }
        $unmapped = DB::table('tenants as t')->leftJoin('tenant_subscriptions as s', 's.tenant_id', '=', 't.id')->whereNull('s.id')->count();
        $this->line("Mapped: $count; Unmapped: $unmapped; Errors: $errors");
        $this->line('Unmapped is informational before enforcement cutover.');
        return $errors === 0 ? self::SUCCESS : self::FAILURE;
    }
}
