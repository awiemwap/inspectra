<?php
namespace App\Providers\Filament;
use App\Models\Tenant;
use App\Http\Middleware\ResolvePanelTenant;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Pages\Dashboard;
use Filament\Http\Middleware\{Authenticate, AuthenticateSession, DisableBladeIconComponents, DispatchServingFilamentEvent};
use Illuminate\Cookie\Middleware\{EncryptCookies, AddQueuedCookiesToResponse};
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
class TenantPanelProvider extends PanelProvider {
    public function panel(Panel $panel): Panel {
        return \App\Support\Ui\PanelTheme::apply($panel)->id('app')->path('app')->login()->brandName('INSPECTRA')->viteTheme('resources/css/filament/inspectra.css')
            ->tenant(Tenant::class)->pages([Dashboard::class, \App\Filament\Tenant\Pages\SubscriptionUsage::class, \App\Filament\Tenant\Pages\Billing::class, \App\Filament\Tenant\Pages\UserManagement::class, \App\Filament\Tenant\Pages\NotificationInbox::class, \App\Filament\Tenant\Pages\KpiDashboard::class, \App\Filament\Tenant\Pages\BrandingAppearance::class, \App\Filament\Tenant\Pages\MyPreferences::class, \App\Filament\Tenant\Pages\LanguagePreferences::class, \App\Filament\Tenant\Pages\PreferencePolicy::class, \App\Filament\Tenant\Pages\FieldOperations::class, \App\Filament\Tenant\Pages\OperationsBoard::class, \App\Filament\Tenant\Pages\OfflineReview::class, \App\Filament\Tenant\Pages\AssetRecapPage::class, \App\Filament\Tenant\Pages\InspectionReportsPage::class])
            ->widgets([\App\Filament\DashboardWidgets\WorkspaceOverview::class])
            ->navigationGroups(\App\Support\Ui\NavigationGroups::tenant())
            ->discoverResources(in: app_path('Filament/Tenant/Resources'), for: 'App\\Filament\\Tenant\\Resources')
            ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->middleware([\App\Http\Middleware\ResolveLocale::class], isPersistent: true)
            ->userMenuItems(\App\Support\Ui\LocaleMenu::items())
            ->authMiddleware([Authenticate::class], isPersistent: true)
            ->tenantMiddleware([ResolvePanelTenant::class], isPersistent: true);
    }
}
