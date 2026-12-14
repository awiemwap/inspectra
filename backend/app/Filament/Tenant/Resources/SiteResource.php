<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\SiteResource\Pages;
class SiteResource extends LocationResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';
    protected static ?int $navigationSort = 10;
    protected static ?string $model = \App\Models\Site::class;
    public static function getPages(): array { return ['index'=>Pages\ListSites::route('/'), 'create'=>Pages\CreateSite::route('/create'), 'edit'=>Pages\EditSite::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.site'); }
    public static function getPluralModelLabel(): string { return __('core.sites'); }
}
