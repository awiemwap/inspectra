<?php

namespace Tests\Feature;

use App\Filament\Tenant\Pages as TenantPages;
use App\Filament\Tenant\Resources as TenantResources;
use App\Filament\Pages as AdminPages;
use App\Filament\Resources\TenantResource;
use App\Support\Ui\NavigationGroups;
use BladeUI\Icons\Factory;
use Filament\Facades\Filament;
use Tests\TestCase;

final class NavigationPresentationTest extends TestCase
{
    public function test_tenant_groups_are_ordered_and_localized_at_render_time(): void
    {
        $groups = NavigationGroups::tenant();
        $this->assertSame(['monitoring', 'locations', 'assets', 'inspections', 'findings', 'subscription', 'workspace', 'preferences'], array_keys($groups));

        $original = app()->getLocale();
        try {
            app()->setLocale('id');
            $this->assertSame('Manajemen Lokasi', $groups['locations']->getLabel());
            $this->assertSame('Langganan & Pembayaran', $groups['subscription']->getLabel());
            app()->setLocale('en');
            $this->assertSame('Location Management', $groups['locations']->getLabel());
            $this->assertSame('Subscription & Billing', $groups['subscription']->getLabel());
        } finally {
            app()->setLocale($original);
        }
    }

    public function test_native_panels_register_the_display_taxonomy(): void
    {
        $this->assertSame(array_keys(NavigationGroups::tenant()), array_keys(Filament::getPanel('app')->getNavigationGroups()));
        $this->assertSame(array_keys(NavigationGroups::admin()), array_keys(Filament::getPanel('admin')->getNavigationGroups()));
    }

    public function test_all_tenant_pages_and_resources_have_their_expected_groups_and_order(): void
    {
        $expected = [
            'monitoring' => [TenantPages\KpiDashboard::class, TenantPages\NotificationInbox::class],
            'locations' => [TenantResources\SiteResource::class, TenantResources\BuildingResource::class, TenantResources\FloorResource::class, TenantResources\AreaResource::class, TenantResources\LocationGeofenceResource::class],
            'assets' => [TenantResources\AssetResource::class, TenantResources\AssetCategoryResource::class, TenantResources\AssetTypeResource::class],
            'inspections' => [TenantResources\InspectionTaskResource::class, TenantResources\InspectionScheduleResource::class, TenantResources\InspectionAssignmentResource::class, TenantResources\ScheduleAssetResource::class, TenantResources\InspectionTemplateResource::class, TenantResources\InspectionTemplateVersionResource::class, TenantResources\InspectionQuestionResource::class, TenantResources\InspectionFollowUpResource::class],
            'findings' => [TenantResources\CorrectiveFindingResource::class],
            'subscription' => [TenantPages\SubscriptionUsage::class, TenantPages\Billing::class],
            'workspace' => [TenantPages\UserManagement::class, TenantPages\BrandingAppearance::class, TenantPages\PreferencePolicy::class],
            'preferences' => [TenantPages\MyPreferences::class, TenantPages\LanguagePreferences::class],
        ];

        foreach ($expected as $group => $classes) {
            foreach ($classes as $index => $class) {
                $this->assertSame($group, $class::getNavigationGroup(), $class);
                $this->assertSame(($index + 1) * 10, $class::getNavigationSort(), $class);
                $this->assertStringStartsWith('heroicon-o-', $class::getNavigationIcon(), $class);
            }
        }
    }

    public function test_admin_groups_dont_leak_tenant_workspace_navigation(): void
    {
        $expected = [
            TenantResource::class => 'tenants',
            AdminPages\SubscriptionPlans::class => 'subscription',
            AdminPages\TenantSubscriptions::class => 'subscription',
            AdminPages\BillingPayments::class => 'subscription',
            AdminPages\AppearanceThemes::class => 'platform',
            AdminPages\LanguagePreferences::class => 'preferences',
        ];

        foreach ($expected as $class => $group) {
            $this->assertSame($group, $class::getNavigationGroup());
            $this->assertStringStartsWith('heroicon-o-', $class::getNavigationIcon());
        }
    }

    public function test_every_declared_outline_icon_resolves_from_existing_heroicons_package(): void
    {
        $icons = [];
        foreach ([app_path('Filament'), resource_path('views/inspectra')] as $root) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file->isFile() || !str_ends_with($file->getFilename(), '.php')) {
                    continue;
                }
                preg_match_all('/heroicon-o-[a-z0-9-]+/', file_get_contents($file->getPathname()), $matches);
                $icons = array_merge($icons, $matches[0]);
            }
        }

        $this->assertNotEmpty($icons);
        foreach (array_unique($icons) as $icon) {
            $this->assertStringContainsString('<svg', app(Factory::class)->svg($icon)->toHtml(), $icon);
        }
    }

    public function test_form_icons_do_not_replace_existing_binding_or_screen_scope(): void
    {
        $source = file_get_contents(resource_path('views/inspectra/user-management.blade.php'));
        foreach (['prefix-icon="heroicon-o-envelope"', 'prefix-icon="heroicon-o-lock-closed"', 'wire:model="email"', 'wire:model="password_confirmation"', 'wire:submit="addMember"', 'wire:submit="inviteMember"', 'wire:loading.attr="disabled"', 'inspectra-member-form'] as $needle) {
            $this->assertStringContainsString($needle, $source);
        }

        $css = file_get_contents(resource_path('css/inspectra/navigation-polish.css'));
        $this->assertStringContainsString('@media screen', $css);
        $this->assertStringContainsString('body:has(.inspectra-theme-marker)', $css);
        $this->assertDoesNotMatchRegularExpression('/(?:^|[;{])\s*(?:display|visibility|pointer-events|position|z-index)\s*:/m', $css);
    }
}
