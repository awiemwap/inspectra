<?php

namespace App\Services\Notifications;

use App\Services\Saas\{CommercialRules, SubscriptionPolicy};
use App\Tenancy\{TenantContext, TenantPermissions};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ReminderInbox
{
    private const MANAGERS = ['owner','admin','supervisor'];
    private const OPERATORS = ['owner', 'admin', 'supervisor', 'inspector'];

    public static function label(string $kind): string
    {
        return match ($kind) {
            'trial_ending' => __('inspectra-ui.reminder_trial_ending'),
            'trial_expired' => __('inspectra-ui.reminder_trial_expired'),
            'inspection_overdue' => __('inspectra-ui.reminder_inspection_overdue'),
            'inspection_escalated' => __('inspectra-ui.reminder_inspection_escalated'),
            'work_order_escalated' => __('inspectra-ui.reminder_work_escalated'),
            'work_order_overdue' => __('inspectra-ui.reminder_work_overdue'),
            default => throw new \LogicException('Unknown reminder kind.'),
        };
    }

    private function rows(string $tenant)
    {
        return DB::table('tenant_notifications')->where('tenant_id', $tenant);
    }

    private function membership(string $tenant, int $user, bool $lock = false): ?object
    {
        $query = DB::table('tenant_memberships as m')
            ->join('users as u', 'u.id', '=', 'm.user_id')
            ->where('m.tenant_id', $tenant)->where('m.user_id', $user)
            ->where('m.status', 'active')
            ->where(fn ($q) => $q->whereNotNull('u.email_verified_at')->orWhere('u.trial_verification_required', false))
            ->select('m.role', 'u.email', 'u.email_verified_at');
        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    /** A fresh stored subject must still match recipient, permission and deadline. */
    public function eligible(object $row, array $policy, string $now, bool $lock = false): ?object
    {
        if (!$policy['can_read']) return null;
        $tenant = $row->tenant_id;
        $member = $this->membership($tenant, (int) $row->user_id, $lock);
        if (!$member) return null;

        if (in_array($row->kind, ['trial_ending', 'trial_expired'], true)) {
            if ($member->role !== 'owner') return null;
            $q = DB::table('tenant_subscriptions')->where('tenant_id', $tenant)->where('id', $row->subject_id);
            $sub = ($lock ? $q->lockForUpdate() : $q)->first();
            if (!$sub || $sub->base_state !== 'trial' || $sub->state !== 'trial'
                || $sub->ends_at !== $row->due_at) return null;
            $within = CarbonImmutable::parse($now, 'UTC')->addDays(3)->format(CommercialRules::FORMAT);
            $valid = $row->kind === 'trial_ending'
                ? $policy['state'] === 'trial' && $now < $row->due_at && $row->due_at <= $within
                : in_array($policy['state'], ['grace_period', 'read_only'], true) && $now >= $row->due_at;
            return $valid ? $member : null;
        }
        if (!in_array($member->role, self::OPERATORS, true) || $row->due_at >= $now) return null;
        $escalated = in_array($row->kind,['inspection_escalated','work_order_escalated'],true);
        if ($escalated && (config('inspectra-notifications.escalation')!==true
            || !in_array($member->role,self::MANAGERS,true)
            || $row->due_at > CarbonImmutable::parse($now,'UTC')->subHours(24)->format(CommercialRules::FORMAT))) return null;
        if (in_array($row->kind,['inspection_overdue','inspection_escalated'],true)) {
            if (!$policy['features']['inspections.execute']) return null;
            $q = DB::table('inspection_tasks as t')->join('assets as a', function ($j) {
                $j->on('a.tenant_id', '=', 't.tenant_id')->on('a.id', '=', 't.asset_id');
            })->where('t.tenant_id', $tenant)->where('t.id', $row->subject_id)
                ->whereIn('t.status', ['pending', 'in_progress'])
                ->when($escalated, fn ($q) => $q->where(fn ($x) => $x->whereNull('t.assigned_user_id')->orWhere('t.assigned_user_id','<>',$row->user_id)), fn ($q) => $q->where('t.assigned_user_id',$row->user_id))
                ->where('t.due_at', $row->due_at)->select('a.code as reference');
        } elseif (in_array($row->kind,['work_order_overdue','work_order_escalated'],true)) {
            if (!\App\Services\LegacyInspectionModules::available()) return null;
            if (!$policy['features']['work_orders.sla'] || !$policy['features']['inspections.execute']) return null;
            $q = DB::table('work_order_items as i')->join('work_orders as o', function ($j) {
                $j->on('o.tenant_id', '=', 'i.tenant_id')->on('o.id', '=', 'i.work_order_id');
            })->where('i.tenant_id', $tenant)->where('i.id', $row->subject_id)
                ->whereIn('o.status', ['assigned', 'in_progress'])
                ->when($escalated, fn ($q) => $q->where(fn ($x) => $x->whereNull('o.assigned_user_id')->orWhere('o.assigned_user_id','<>',$row->user_id)), fn ($q) => $q->where('o.assigned_user_id',$row->user_id))
                ->whereIn('i.status', ['assigned', 'in_progress'])->whereNull('i.remediated_at')
                ->where('i.due_at', $row->due_at)->select('o.number as reference');
        } else {
            return null;
        }
        $subject = ($lock ? $q->lockForUpdate() : $q)->first();
        if (!$subject) return null;
        $member->reference = $subject->reference;
        return $member;
    }

    private function enqueue(string $tenant, int $user, string $kind, string $subject, string $due, array $policy, string $now): int
    {
        $row = [
            'tenant_id' => $tenant, 'user_id' => $user, 'kind' => $kind, 'subject_id' => $subject, 'due_at' => $due,
            'dedupe_key' => hash('sha256', implode('|', [$kind, $subject, $due])),
            'created_at' => $now, 'id' => (string) Str::ulid(),
        ];
        if ($this->rows($tenant)->where('user_id', $user)->where('dedupe_key', $row['dedupe_key'])->lockForUpdate()->first()) return 0;
        $member = $this->eligible((object) $row, $policy, $now, true);
        if (!$member) return 0;
        $email = config('inspectra-notifications.email') === true && $member->email_verified_at !== null;
        DB::table('tenant_notifications')->insert($row + [
            'mail_state' => $email ? 'pending' : 'disabled',
            'mail_next_at' => $email ? $now : null,
        ]);
        return 1;
    }

    private function escalate(string $tenant, string $kind, string $id, string $due, ?int $assigned, array $policy, string $now): int
    {
        if (config('inspectra-notifications.escalation')!==true
            || $due > CarbonImmutable::parse($now,'UTC')->subHours(24)->format(CommercialRules::FORMAT)) return 0;
        $count = 0;
        foreach (DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('status','active')
            ->whereIn('role',self::MANAGERS)->when($assigned!==null,fn ($q)=>$q->where('user_id','<>',$assigned))->lazyById(100) as $manager) {
            $count += $this->enqueue($tenant,(int)$manager->user_id,$kind,$id,$due,$policy,$now);
        }
        return $count;
    }

    /** Called by the trusted CLI. Serializes generation with commercial changes. */
    public function generateTenant(string $tenant): int
    {
        return DB::transaction(function () use ($tenant) {
            if (DB::table('tenants')->where('id', $tenant)->lockForUpdate()->first()?->status !== 'active') return 0;
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            if (!$policy['can_read']) return 0;
            $now = CommercialRules::now();
            $count = 0;
            $sub = DB::table('tenant_subscriptions')->where('tenant_id', $tenant)->lockForUpdate()->first();
            if ($sub?->base_state === 'trial') {
                $within = CarbonImmutable::parse($now, 'UTC')->addDays(3)->format(CommercialRules::FORMAT);
                if ($sub->ends_at <= $within) {
                    $kind = $sub->ends_at <= $now ? 'trial_expired' : 'trial_ending';
                    foreach (DB::table('tenant_memberships')->where('tenant_id', $tenant)->where('status', 'active')
                        ->where('role', 'owner')->lazyById(100) as $member) {
                        $count += $this->enqueue($tenant, (int) $member->user_id, $kind, (string) $sub->id, $sub->ends_at, $policy, $now);
                    }
                }
            }
            if ($policy['features']['inspections.execute']) {
                foreach (DB::table('inspection_tasks')->where('tenant_id', $tenant)->when(config('inspectra-notifications.escalation')!==true,fn ($q)=>$q->whereNotNull('assigned_user_id'))
                    ->whereIn('status', ['pending', 'in_progress'])->where('due_at', '<', $now)->lazyById(100) as $task) {
                    if ($task->assigned_user_id!==null) $count += $this->enqueue($tenant, (int) $task->assigned_user_id, 'inspection_overdue', $task->id, $task->due_at, $policy, $now);
                    $count += $this->escalate($tenant,'inspection_escalated',$task->id,$task->due_at,$task->assigned_user_id===null?null:(int)$task->assigned_user_id,$policy,$now);
                }
            }
            if (\App\Services\LegacyInspectionModules::available() && $policy['features']['work_orders.sla'] && $policy['features']['inspections.execute']) {
                $query = DB::table('work_order_items as i')->join('work_orders as o', function ($j) {
                    $j->on('o.tenant_id', '=', 'i.tenant_id')->on('o.id', '=', 'i.work_order_id');
                })->where('i.tenant_id', $tenant)->whereIn('o.status', ['assigned', 'in_progress'])
                    ->whereIn('i.status', ['assigned', 'in_progress'])->whereNull('i.remediated_at')
                    ->where('i.due_at', '<', $now)->select('i.id', 'i.due_at', 'o.assigned_user_id');
                foreach ($query->lazyById(100, 'i.id', 'id') as $item) {
                    if ($item->assigned_user_id!==null) $count += $this->enqueue($tenant, (int) $item->assigned_user_id, 'work_order_overdue', $item->id, $item->due_at, $policy, $now);
                    $count += $this->escalate($tenant,'work_order_escalated',$item->id,$item->due_at,$item->assigned_user_id===null?null:(int)$item->assigned_user_id,$policy,$now);
                }
            }
            return $count;
        }, 3);
    }

    public function canAccess(): bool
    {
        if (!app(TenantPermissions::class)->roleAllows('dashboard.view')) return false;
        return app(SubscriptionPolicy::class)->forCurrentTenant()['can_read'];
    }

    public function listing(): array
    {
        // Retained for existing service callers; browser uses cursor pages.
        return $this->page(null,100)['items'];
    }

    public function page(?string $before = null, int $limit = 25): array
    {
        abort_unless($this->canAccess(),403);
        abort_unless($limit>=1 && $limit<=100 && ($before===null || preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/iD',$before)===1),422);
        $tenant = app(TenantContext::class)->id();
        $user = (int) auth()->id();
        return DB::transaction(function () use ($tenant,$user,$before,$limit) {
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            abort_unless($policy['can_read'] && $this->membership($tenant,$user,true),403);
            $now = CommercialRules::now();
            $raw = $this->rows($tenant)->where('user_id',$user)->when($before!==null,fn ($q)=>$q->where('id','<',$before))
                ->orderByDesc('id')->limit($limit+1)->get();
            $slice = $raw->take($limit);
            $items = [];
            foreach ($slice as $row) {
                if ($member = $this->eligible($row,$policy,$now,true)) {
                    $row->reference = $member->reference ?? null;
                    $items[] = $row;
                }
            }
            return ['items'=>$items,'next'=>$raw->count()>$limit ? $slice->last()->id : null];
        },3);
    }

    public function markRead(string $id): void
    {
        abort_unless($this->canAccess(), 403);
        abort_unless(preg_match('/^[0-7][0-9A-HJKMNP-TV-Z]{25}$/iD', $id) === 1, 404);
        $tenant = app(TenantContext::class)->id();
        $user = (int) auth()->id();
        DB::transaction(function () use ($tenant, $user, $id) {
            DB::table('tenants')->where('id', $tenant)->lockForUpdate()->first();
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            $q = $this->rows($tenant)->where('user_id', $user)->where('id', $id);
            $row = $q->lockForUpdate()->first();
            $now = CommercialRules::now();
            abort_unless($row && $this->eligible($row, $policy, $now, true), 404);
            $q->whereNull('read_at')->update(['read_at' => $now]);
        });
    }
}
