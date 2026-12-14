<?php

namespace App\Filament\DashboardWidgets;

use App\Filament\Pages as Pages;
use App\Filament\Resources\TenantResource;
use App\Services\HomeDashboard;
use App\Services\Saas\PlanCatalog;
use Filament\Widgets\Widget;
use Livewire\Attributes\Locked;

final class PlatformOverview extends Widget
{
    protected string $view = 'inspectra.home-dashboard';
    protected int|string|array $columnSpan = 'full';
    protected static bool $isLazy = false;
    #[Locked] public string $subject='';
    public static function canView(): bool {return PlanCatalog::authorized();}
    public function mount(): void {$this->subject=app(HomeDashboard::class)->platformSubject();}
    public function hydrate(): void {abort_unless($this->subject===app(HomeDashboard::class)->platformSubject(),403);}
    protected function getViewData(): array
    {
        $this->hydrate();$overview=app(HomeDashboard::class)->platform();$links=[];
        if (TenantResource::canAccess()) $links[]=['label'=>__('core.tenants'),'url'=>TenantResource::getUrl('index'),'icon'=>'heroicon-o-building-office-2'];
        if (Pages\SubscriptionPlans::canAccess()) $links[]=['label'=>__('dashboard.plans_link'),'url'=>Pages\SubscriptionPlans::getUrl(),'icon'=>'heroicon-o-clipboard-document-list'];
        if (Pages\TenantSubscriptions::canAccess()) $links[]=['label'=>__('dashboard.subscriptions_link'),'url'=>Pages\TenantSubscriptions::getUrl(),'icon'=>'heroicon-o-clipboard-document-check'];
        if (Pages\BillingPayments::canAccess()) $links[]=['label'=>__('dashboard.billing_review_link'),'url'=>Pages\BillingPayments::getUrl(),'icon'=>'heroicon-o-credit-card'];
        $this->hydrate();return compact('overview','links');
    }
}
