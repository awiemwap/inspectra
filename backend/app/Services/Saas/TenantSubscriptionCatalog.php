<?php

namespace App\Services\Saas;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Internal platform commercial administration; actor -> tenant -> subscription -> grant. */
final class TenantSubscriptionCatalog
{
    private function actor(): int
    {
        abort_unless(PlanCatalog::authorized(), 403);
        return (int) auth()->id();
    }

    private function lockActor(int $id): void
    {
        abort_unless((int) auth()->id() === $id && User::query()->whereKey($id)->lockForUpdate()->first()?->is_super_admin === true, 403);
    }

    private function tenant(string $id, bool $lock = false): object
    {
        $q = DB::table('tenants')->where('id', $id);
        $tenant = ($lock ? $q->lockForUpdate() : $q)->first();
        abort_unless($tenant, 404);
        return $tenant;
    }

    private function sub(string $tenant, bool $lock = false): ?object
    {
        $q = DB::table('tenant_subscriptions')->where('tenant_id', $tenant);
        return ($lock ? $q->lockForUpdate() : $q)->first();
    }

    private function version(mixed $id): array
    {
        return app(SubscriptionPolicy::class)->version(CommercialRules::number($id, SaasRegistry::MAX_LIMIT, 'versionId'));
    }

    private function event(string $table, string $subject, int $actor, string $action, string $reason, ?array $before, array $after, int $revision, ?string $at = null): void
    {
        DB::table($table)->insert(['tenant_id' => $after['tenant_id'], $subject => $after['id'],
            'actor_id' => $actor, 'action' => $action, 'reason' => $reason, 'revision' => $revision,
            'before_snapshot' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_snapshot' => json_encode($after, JSON_THROW_ON_ERROR), 'created_at' => $at ?? CommercialRules::now()]);
    }

    private function mapping(object $tenant, mixed $versionId, mixed $start, mixed $end, mixed $grace): array
    {
        if ($tenant->status !== 'active' || $this->sub($tenant->id)) CommercialRules::reject();
        $window = CommercialRules::window($start, $end, CommercialRules::date($grace));
        $v = $this->version($versionId);
        $base = $v['settings']['billing_interval'] === 'trial' ? 'trial' : 'active';
        return ['tenant_id' => $tenant->id, 'plan_version_id' => $v['id'], 'state' => $base, 'base_state' => $base,
            'source' => 'legacy_assignment', 'revision' => 0] + $window;
    }

    public function previewAssignment(string $tenantId, mixed $versionId, mixed $start, mixed $end, mixed $grace): array
    {
        $this->actor();
        $data = $this->mapping($this->tenant($tenantId), $versionId, $start, $end, $grace);
        $version = $this->version($data['plan_version_id']);
        return ['assignment' => $data, 'name' => $version['settings']['name'], 'version_number' => $version['version_number'],
            'effective_state' => CommercialRules::state('active', $data, CommercialRules::now())];
    }

    public function assign(string $tenantId, mixed $versionId, mixed $start, mixed $end, mixed $grace, mixed $reason, array $confirmed): array
    {
        $actor = $this->actor();
        $reason = app(SaasRegistry::class)->reason($reason);
        return DB::transaction(function () use ($actor, $tenantId, $versionId, $start, $end, $grace, $reason, $confirmed) {
            $this->lockActor($actor);
            $tenant = $this->tenant($tenantId, true);
            // Serialize on stable parent even if the subscription does not exist.
            // Locking read is mandatory under MariaDB repeatable read.
            if ($this->sub($tenantId, true)) CommercialRules::reject();
            $data = $this->mapping($tenant, $versionId, $start, $end, $grace);
            if ($confirmed !== $data) CommercialRules::reject('subscription', 'inspectra-ui.saas_sub_preview_required');
            $id = DB::table('tenant_subscriptions')->insertGetId($data + ['updated_at' => CommercialRules::now()]);
            $after = ['id' => (int) $id] + $data;
            $this->event('tenant_subscription_events', 'subscription_id', $actor, 'assign', $reason, null, $after, 0);
            return $after;
        });
    }

    public function transition(string $tenantId, int $expectedRevision, string $action, mixed $reason, array $input = []): array
    {
        $actor = $this->actor();
        $reason = app(SaasRegistry::class)->reason($reason);
        return DB::transaction(function () use ($actor, $tenantId, $expectedRevision, $action, $reason, $input) {
            $this->lockActor($actor);
            $tenant = $this->tenant($tenantId, true);
            $row = $this->sub($tenantId, true);
            if (!$row) CommercialRules::reject();
            $before = CommercialRules::subscriptionSnapshot($row);
            if ($before['revision'] !== $expectedRevision || $before['state'] === 'archived' || $expectedRevision >= 4294967295) {
                CommercialRules::reject('subscription', 'inspectra-ui.saas_conflict');
            }
            app(SubscriptionPolicy::class)->validatePlan($before, $this->version($before['plan_version_id']));
            $live = in_array($before['state'], ['trial', 'active'], true);
            $after = $before;
            switch ($action) {
                case 'extend':
                    if ($before['source'] === 'manual_payment') CommercialRules::reject('subscription');
                    if (!$live || $tenant->status !== 'active') CommercialRules::reject();
                    $window = CommercialRules::window($before['starts_at'], $input['ends_at'] ?? null, CommercialRules::date($input['grace_ends_at'] ?? null));
                    if ($window['ends_at'] < $before['ends_at'] || $window['grace_ends_at'] < $before['grace_ends_at']
                        || ($window['ends_at'] === $before['ends_at'] && $window['grace_ends_at'] === $before['grace_ends_at'])) CommercialRules::reject('dates');
                    $after = array_replace($after, $window);
                    break;
                case 'switch':
                    if ($before['source'] === 'manual_payment') CommercialRules::reject('subscription');
                    if (!$live || $tenant->status !== 'active') CommercialRules::reject();
                    $version = $this->version($input['version_id'] ?? null);
                    if ($before['plan_version_id'] === $version['id']) CommercialRules::reject('versionId');
                    $after['plan_version_id'] = $version['id'];
                    app(SubscriptionPolicy::class)->validatePlan($after, $version);
                    $this->validateProjection($after, $version);
                    break;
                case 'suspend':
                    if (!$live) CommercialRules::reject();
                    $after['state'] = 'suspended';
                    break;
                case 'resume':
                    if ($before['state'] !== 'suspended' || $tenant->status !== 'active') CommercialRules::reject();
                    $after['state'] = $before['base_state'];
                    break;
                case 'archive':
                    if ($before['state'] !== 'suspended' && CommercialRules::state('active', $before, CommercialRules::now()) !== 'read_only') CommercialRules::reject();
                    $after['state'] = 'archived';
                    break;
                default: CommercialRules::reject();
            }
            $after['revision']++;
            $changes = array_diff_assoc($after, $before);
            if (DB::table('tenant_subscriptions')->where('tenant_id', $tenantId)->where('id', $before['id'])
                    ->where('revision', $expectedRevision)->update($changes + ['updated_at' => CommercialRules::now()]) !== 1) CommercialRules::reject();
            $this->event('tenant_subscription_events', 'subscription_id', $actor, $action, $reason, $before, $after, $after['revision']);
            return $after;
        });
    }

    /** Internal only: approval evidence and subscription transition MUST commit together. */
    public function applyVerifiedPayment(string $tenantId, string $invoiceId): array
    {
        if (DB::transactionLevel() < 1) throw new \LogicException('Billing transaction required.');
        $actor = $this->actor();
        $this->lockActor($actor);
        $tenant = $this->tenant($tenantId, true);
        $row = $this->sub($tenantId, true);
        $invoice = DB::table('billing_invoices')->where('tenant_id',$tenantId)->where('id',$invoiceId)->lockForUpdate()->first();
        $payment = DB::table('billing_verified_payments')->where('tenant_id',$tenantId)->where('invoice_id',$invoiceId)->lockForUpdate()->first();
        if (!$row || !$invoice || !$payment || $tenant->status !== 'active' || $invoice->status !== 'review'
            || $payment->applied_revision !== null || (int)$payment->verified_by !== $actor
            || (int)$payment->amount_minor !== (int)$invoice->amount_minor || $payment->currency !== $invoice->currency
            || (int)$invoice->subscription_id !== (int)$row->id || (int)$invoice->subscription_revision !== (int)$row->revision) CommercialRules::reject('invoice','inspectra-ui.saas_conflict');
        $before = CommercialRules::subscriptionSnapshot($row);
        app(SubscriptionPolicy::class)->validatePlan($before,$this->version($before['plan_version_id']));
        $version = $this->version($invoice->plan_version_id);
        BillingService::validateQuote($invoice,$version);
        $after = BillingTerms::period($before,$version,CommercialRules::date($payment->verified_at));
        app(SubscriptionPolicy::class)->validatePlan($after,$version);
        $this->validateProjection($after,$version);
        if (DB::table('tenant_subscriptions')->where('tenant_id',$tenantId)->where('id',$before['id'])->where('revision',$before['revision'])
            ->update(array_diff_assoc($after,$before)+['updated_at'=>$payment->verified_at]) !== 1) CommercialRules::reject('invoice');
        $this->event('tenant_subscription_events','subscription_id',$actor,'paid_activation','Paid invoice '.$invoiceId,$before,$after,$after['revision'],$payment->verified_at);
        DB::table('billing_verified_payments')->where('invoice_id',$invoiceId)->update(['applied_revision'=>$after['revision']]);
        return $after;
    }

    /** Bound live/future grants; reject ambiguous/overflowing current or future configuration. */
    private function validateProjection(array $sub, array $version, ?array $new = null, ?int $omit = null): void
    {
        $now = CommercialRules::now();
        $rows = DB::table('tenant_commercial_grants')->where('tenant_id', $sub['tenant_id'])
            ->where('ends_at', '>', $now)->whereNull('revoked_at')->orderBy('id')->lockForUpdate()->limit(251)->get();
        $grants = [];
        foreach ($rows as $row) {
            if ((int) $row->id !== $omit) $grants[] = CommercialRules::grantSnapshot($row);
        }
        if ($new !== null) $grants[] = $new;
        if (count($grants) > 250) CommercialRules::reject('grant');
        $boundaries = [$now => true];
        foreach ($grants as $grant) {
            foreach ([$grant['starts_at'], $grant['ends_at']] as $at) {
                if ($at > $now) $boundaries[$at] = true;
            }
        }
        foreach (array_keys($boundaries) as $at) {
            app(SubscriptionPolicy::class)->evaluate('active', $sub, $version, $grants, $at);
        }
    }

    public function createGrant(string $tenantId, int $expectedRevision, mixed $kind, mixed $key, mixed $mode, mixed $amount, mixed $start, mixed $end, mixed $reason): array
    {
        $actor = $this->actor();
        $reason = app(SaasRegistry::class)->reason($reason);
        $data = CommercialRules::grant($kind, $key, $mode, $amount, $start, $end);
        return DB::transaction(function () use ($actor, $tenantId, $expectedRevision, $data, $reason) {
            $this->lockActor($actor);
            $tenant = $this->tenant($tenantId, true);
            $row = $this->sub($tenantId, true);
            if (!$row || $tenant->status !== 'active' || !in_array($row->state, ['active', 'trial'], true)
                || (int) $row->revision !== $expectedRevision) CommercialRules::reject();
            $sub = CommercialRules::subscriptionSnapshot($row);
            $version = $this->version($sub['plan_version_id']);
            app(SubscriptionPolicy::class)->validatePlan($sub, $version);
            if ($data['ends_at'] <= CommercialRules::now()) CommercialRules::reject('dates');
            if (str_ends_with($data['kind'], '_override')) {
                foreach (DB::table('tenant_commercial_grants')->where('tenant_id', $tenantId)->where('kind', $data['kind'])
                    ->where('registry_key', $data['registry_key'])->where('starts_at', '<', $data['ends_at'])
                    ->where('ends_at', '>', $data['starts_at'])->lockForUpdate()->get() as $existing) {
                    if (CommercialRules::overlap($data + ['revoked_at' => null], CommercialRules::grantSnapshot($existing))) {
                        CommercialRules::reject('grant', 'inspectra-ui.saas_sub_overlap');
                    }
                }
            }
            $data = ['tenant_id' => $tenantId, 'subscription_id' => $sub['id']] + $data + ['revoked_at' => null];
            $this->validateProjection($sub, $version, $data);
            $id = DB::table('tenant_commercial_grants')->insertGetId($data);
            $after = ['id' => (int) $id] + $data;
            $this->event('tenant_commercial_grant_events', 'grant_id', $actor, 'create', $reason, null, $after, 0);
            return $after;
        });
    }

    public function revokeGrant(string $tenantId, int $grantId, mixed $reason): void
    {
        $actor = $this->actor();
        $reason = app(SaasRegistry::class)->reason($reason);
        DB::transaction(function () use ($actor, $tenantId, $grantId, $reason) {
            $this->lockActor($actor);
            $this->tenant($tenantId, true);
            $sub = $this->sub($tenantId, true);
            $row = DB::table('tenant_commercial_grants')->where('tenant_id', $tenantId)->where('id', $grantId)->lockForUpdate()->first();
            abort_unless($row && $sub && (int) $row->subscription_id === (int) $sub->id, 404);
            $before = CommercialRules::grantSnapshot($row);
            if ($before['revoked_at'] !== null) CommercialRules::reject('grant');
            $after = array_replace($before, ['revoked_at' => CommercialRules::now()]);
            // Removing a quota override may expose excessive stacked add-ons.
            // Remove those add-ons first; revoking any add-on is always allowed for repair.
            if ($before['kind'] === 'quota_override' && $before['ends_at'] > $after['revoked_at']) {
                $snapshot = CommercialRules::subscriptionSnapshot($sub);
                $this->validateProjection($snapshot, $this->version($snapshot['plan_version_id']), null, $grantId);
            }
            if (DB::table('tenant_commercial_grants')->where('tenant_id', $tenantId)->where('id', $grantId)
                    ->whereNull('revoked_at')->update(['revoked_at' => $after['revoked_at']]) !== 1) CommercialRules::reject('grant');
            $this->event('tenant_commercial_grant_events', 'grant_id', $actor, 'revoke', $reason, $before, $after, 1);
        });
    }

    public function inventory(string $search, bool $unmapped, int $page): array
    {
        $this->actor();
        $search = app(SaasRegistry::class)->text($search, 80, 'search', false);
        $q = DB::table('tenants as t')->leftJoin('tenant_subscriptions as s', 's.tenant_id', '=', 't.id')
            ->leftJoin('subscription_plan_versions as v', 'v.id', '=', 's.plan_version_id')
            ->select('t.id', 't.name', 't.slug', 't.status', 's.plan_version_id', 'v.name as plan_name');
        if ($search !== '') $q->where(fn ($q) => $q->where('t.id', $search)->orWhere('t.name', 'like', '%'.$search.'%')->orWhere('t.slug', 'like', '%'.$search.'%'));
        if ($unmapped) $q->whereNull('s.id');
        return $q->orderBy('t.id')->offset($this->offset($page))->limit(26)->get()->all();
    }

    private function offset(int $page): int
    {
        abort_unless($page >= 1 && $page <= 100000, 422);
        return ($page - 1) * 25;
    }

    public function published(int $page): array
    {
        $this->actor();
        return DB::table('subscription_plan_versions')->where('status', 'published')
            ->select('id', 'name', 'version_number', 'billing_interval')->orderByDesc('id')->offset($this->offset($page))->limit(26)->get()->all();
    }

    public function detail(string $id, int $page = 1): array
    {
        $this->actor();
        $tenant = $this->tenant($id);
        $row = $this->sub($id);
        return ['tenant' => $tenant, 'subscription' => $row ? CommercialRules::subscriptionSnapshot($row) : null,
            'policy' => app(SubscriptionPolicy::class)->forAdmin($id),
            'grants' => DB::table('tenant_commercial_grants')->where('tenant_id', $id)->orderByDesc('id')
                ->offset($this->offset($page))->limit(26)->get()->all(),
            'history' => DB::table('tenant_subscription_events')->where('tenant_id', $id)->orderByDesc('id')->limit(25)->get()->all(),
            'grantHistory' => DB::table('tenant_commercial_grant_events')->where('tenant_id', $id)->orderByDesc('id')->limit(25)->get()->all()];
    }
}
