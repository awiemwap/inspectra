<?php

namespace App\Services;

use App\Models\{Asset,InspectionTask,TenantMembership};
use App\Services\Saas\{CommercialGate,PlanCatalog};
use App\Support\Ui\CoreLabels;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;

/** Basic, read-only overview. Reuses real record visibility; never replaces KPI/report permissions. */
final class HomeDashboard
{
    public function tenantSubject(): string
    {
        abort_unless(app(TenantPermissions::class)->roleAllows('dashboard.view'),403);
        return auth()->id().':'.app(TenantContext::class)->id();
    }

    public function platformSubject(): string
    {
        abort_unless(PlanCatalog::authorized(),403);
        return (string)auth()->id();
    }

    private function metric(string $key,string $label,int $value,string $icon,string $tone='primary'): array
    {
        return compact('key','label','value','icon','tone');
    }

    public function tenant(): array
    {
        $subject=$this->tenantSubject();$tenant=app(TenantContext::class)->id();
        $membership=TenantMembership::query()->with('tenant')->where('tenant_id',$tenant)->where('user_id',auth()->id())->where('status','active')->firstOrFail();
        $role=$membership->role->value;$permissions=app(TenantPermissions::class);$gate=app(CommercialGate::class);
        $enabled=$permissions->allows('dashboard.view');
        $metrics=[];$recent=[];$taskScope=null;$showRecent=false;
        $description=match($role) {
            'owner'=>__('dashboard.owner_help'), 'admin'=>__('dashboard.admin_help'),
            'supervisor'=>__('dashboard.supervisor_help'), 'inspector'=>__('dashboard.inspector_help'),
            default=>__('dashboard.viewer_help'),
        };
        // Even the basic overview honors the commercial feature. Do not disclose metrics if disabled.
        if ($enabled) {
            if ($permissions->allows('assets.view')) {
                $metrics[]=$this->metric('assets',__('dashboard.active_assets'),Asset::query()->where('is_active',true)->count(),'heroicon-o-cube');
            }
            if ($permissions->allows('templates.view') && $gate->allows('inspections.execute','read')) {
                $all=$permissions->allows('schedules.manage','read') || $permissions->allows('reports.view');
                $taskScope=$all?__('dashboard.tenant_tasks'):__('dashboard.my_tasks');
                // The identical query used by registered task resource, not a new unscoped report.
                $tasks=app(InspectionTaskAssignment::class)->visible(InspectionTask::query());
                $now=now('UTC')->format('Y-m-d H:i:s');
                $counts=(clone $tasks)->selectRaw("SUM(CASE WHEN inspection_tasks.status='pending' THEN 1 ELSE 0 END) AS pending,
                    SUM(CASE WHEN inspection_tasks.status='pending' AND inspection_tasks.due_at < ? THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN inspection_tasks.status='in_progress' THEN 1 ELSE 0 END) AS in_progress,
                    SUM(CASE WHEN inspection_tasks.status='submitted' THEN 1 ELSE 0 END) AS submitted,
                    SUM(CASE WHEN inspection_tasks.status='completed' THEN 1 ELSE 0 END) AS completed",[$now])->toBase()->first();
                $metrics[]=$this->metric('pending',__('dashboard.pending'),(int)$counts->pending,'heroicon-o-clipboard-document-list');
                $metrics[]=$this->metric('overdue',__('dashboard.overdue'),(int)$counts->overdue,'heroicon-o-exclamation-triangle','danger');
                $metrics[]=$this->metric('in_progress',__('dashboard.in_progress'),(int)$counts->in_progress,'heroicon-o-arrow-path','warning');
                $metrics[]=$this->metric('submitted',$all?__('dashboard.awaiting_review'):__('dashboard.my_submitted'),(int)$counts->submitted,'heroicon-o-clock','warning');
                $metrics[]=$this->metric('completed',__('dashboard.completed'),(int)$counts->completed,'heroicon-o-check-circle','success');
                if ($permissions->allows('assets.view')) {
                    $showRecent=true;
                    $zone=in_array($membership->tenant->timezone,timezone_identifiers_list(),true)?$membership->tenant->timezone:'UTC';
                    $recent=(clone $tasks)->whereIn('inspection_tasks.status',['pending','in_progress','submitted'])
                        ->with('asset:id,tenant_id,code,name')->orderBy('due_at')->orderBy('id')->limit(5)->get()
                        ->map(fn($task)=>[
                            'name'=>$task->asset?->name,'code'=>$task->asset?->code,'status'=>$task->status,
                            'due'=>\App\Support\Ui\LocaleFormat::date($task->due_at->setTimezone($zone),true),
                        ])->all();
                }
            }
            if (app(InspectionReports::class)->canView()) {
                $fitness=app(InspectionReports::class)->fitness('',1,false,true);
                $metrics[]=$this->metric('assets_attention',__('asset-report.attention'),$fitness['stats']['attention'],'heroicon-o-exclamation-triangle','danger');
            }
            if (app(\App\Services\Saas\OwnerMembers::class)->canAccess()) {
                $metrics[]=$this->metric('members',__('dashboard.active_members'),TenantMembership::query()->where('tenant_id',$tenant)->where('status','active')->count(),'heroicon-o-users');
            }
        }
        // Recheck fresh identity and permission before returning any records to the widget.
        abort_unless($subject===$this->tenantSubject() && TenantMembership::query()->whereKey($membership->id)->where('role',$role)->where('status','active')->exists(),403);
        if ($enabled) $permissions->authorize('dashboard.view');
        return ['name'=>auth()->user()->name,'workspace'=>$membership->tenant->name,'role'=>CoreLabels::status($role),
            'description'=>$description,'enabled'=>$enabled,'metrics'=>$metrics,'taskScope'=>$taskScope,'recent'=>$recent,'showRecent'=>$showRecent];
    }

    public function platform(): array
    {
        $subject=$this->platformSubject();
        $tenants=DB::table('tenants')->selectRaw("COUNT(*) AS total, SUM(CASE WHEN status='active' THEN 1 ELSE 0 END) AS active, SUM(CASE WHEN status='suspended' THEN 1 ELSE 0 END) AS suspended")->first();
        $metrics=[
            $this->metric('total_tenants',__('dashboard.total_tenants'),(int)$tenants->total,'heroicon-o-building-office-2'),
            $this->metric('active_tenants',__('dashboard.active_tenants'),(int)$tenants->active,'heroicon-o-check-circle','success'),
            $this->metric('suspended_tenants',__('dashboard.suspended_tenants'),(int)$tenants->suspended,'heroicon-o-exclamation-triangle','warning'),
            $this->metric('published_versions',__('dashboard.published_versions'),DB::table('subscription_plan_versions')->where('status','published')->count(),'heroicon-o-clipboard-document-list'),
            $this->metric('billing_review',__('dashboard.billing_review'),DB::table('billing_invoices')->where('status','review')->count(),'heroicon-o-credit-card','warning'),
        ];
        abort_unless($subject===$this->platformSubject(),403);
        return ['name'=>auth()->user()->name,'workspace'=>__('dashboard.platform'),'role'=>__('dashboard.super_admin'),
            'description'=>__('dashboard.platform_help'),'enabled'=>true,'metrics'=>$metrics,'taskScope'=>null,'recent'=>[],'showRecent'=>false];
    }
}
