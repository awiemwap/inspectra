<?php

namespace App\Support\Ui;

use Filament\Navigation\NavigationGroup;

/**
 * Display taxonomy only. Filament still registers and authorizes its own items.
 * Stable group keys are independent of the locale; labels resolve in the request.
 */
final class NavigationGroups
{
    /** @return array<string, NavigationGroup> */
    public static function tenant(): array
    {
        return [
            'monitoring' => NavigationGroup::make()->label(fn (): string => __('core.nav_monitoring')),
            'locations' => NavigationGroup::make()->label(fn (): string => __('core.location_management')),
            'assets' => NavigationGroup::make()->label(fn (): string => __('core.asset_management')),
            'inspections' => NavigationGroup::make()->label(fn (): string => __('inspection-management.inspection_management')),
            'findings' => NavigationGroup::make()->label(fn (): string => __('findings.finding_management')),
            'subscription' => NavigationGroup::make()->label(fn (): string => __('core.nav_subscription')),
            'workspace' => NavigationGroup::make()->label(fn (): string => __('core.nav_workspace')),
            'preferences' => NavigationGroup::make()->label(fn (): string => __('core.nav_preferences')),
        ];
    }

    /** @return array<string, NavigationGroup> */
    public static function admin(): array
    {
        return [
            'tenants' => NavigationGroup::make()->label(fn (): string => __('core.nav_tenants')),
            'subscription' => NavigationGroup::make()->label(fn (): string => __('core.nav_subscription')),
            'platform' => NavigationGroup::make()->label(fn (): string => __('core.nav_platform')),
            'preferences' => NavigationGroup::make()->label(fn (): string => __('core.nav_preferences')),
        ];
    }
}
