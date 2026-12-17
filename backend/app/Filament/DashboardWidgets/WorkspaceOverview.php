<?php

namespace App\Filament\DashboardWidgets;

use App\Filament\Tenant\Pages as Pages;
use App\Filament\Tenant\Resources as Resources;
use App\Services\HomeDashboard;
use App\Tenancy\TenantPermissions;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

final class WorkspaceOverview extends Widget
{
    protected string $view = 'inspectra.home-dashboard';
    protected int|string|array $columnSpan = 'full';
    protected static bool $isLazy = false;
    #[Locked] public string $subject='';
    public static function canView(): bool {return app(TenantPermissions::class)->roleAllows('dashboard.view');}
    public function mount(): void {$this->subject=app(HomeDashboard::class)->tenantSubject();}
    public function hydrate(): void {abort_unless($this->subject===app(HomeDashboard::class)->tenantSubject(),403);}
    protected function getViewData(): array
    {
        $this->hydrate();$overview=app(HomeDashboard::class)->tenant();$links=[];
        if (Resources\AssetResource::canAccess()) $links[]=['label'=>__('dashboard.assets_link'),'url'=>Resources\AssetResource::getUrl('index'),'icon'=>'heroicon-o-cube'];
        if (Resources\InspectionTaskResource::canAccess()) $links[]=['label'=>__('dashboard.tasks_link'),'url'=>Resources\InspectionTaskResource::getUrl('index'),'icon'=>'heroicon-o-clipboard-document-check'];
        if (Resources\InspectionFollowUpResource::canAccess()) $links[]=['label'=>__('followup.title'),'url'=>Resources\InspectionFollowUpResource::getUrl('index'),'icon'=>'heroicon-o-clipboard-document-check'];
        if (Pages\InspectionReportsPage::canAccess()) $links[]=['label'=>__('asset-report.title'),'url'=>Pages\InspectionReportsPage::getUrl(),'icon'=>'heroicon-o-document-chart-bar'];
        if (Pages\KpiDashboard::canAccess()) $links[]=['label'=>__('inspectra-ui.kpi_dashboard'),'url'=>Pages\KpiDashboard::getUrl(),'icon'=>'heroicon-o-chart-bar-square'];
        if (Pages\NotificationInbox::canAccess()) $links[]=['label'=>__('inspectra-ui.reminder_title'),'url'=>Pages\NotificationInbox::getUrl(),'icon'=>'heroicon-o-bell-alert'];
        if (Pages\UserManagement::canAccess()) $links[]=['label'=>__('inspectra-ui.members_title'),'url'=>Pages\UserManagement::getUrl(),'icon'=>'heroicon-o-users'];
        if (Pages\SubscriptionUsage::canAccess()) $links[]=['label'=>__('inspectra-ui.saas_usage'),'url'=>Pages\SubscriptionUsage::getUrl(),'icon'=>'heroicon-o-chart-pie'];
        if (Pages\Billing::canAccess()) $links[]=['label'=>__('dashboard.billing_link'),'url'=>Pages\Billing::getUrl(),'icon'=>'heroicon-o-credit-card'];
        $this->hydrate();return compact('overview','links');
    }
}
