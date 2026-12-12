<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetResource\Pages;
class AssetResource extends AssetBaseResource {
    protected static ?string $model = \App\Models\Asset::class;
    protected static ?string $parentField = 'area_id';
    protected static ?string $parentModel = \App\Models\Area::class;
    protected static ?string $parentRelation = 'area';
    protected static ?string $navigationLabel = 'Asset Registry';
    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table {
        $table = parent::table($table);
        $manage = fn (): bool => app(\App\Tenancy\TenantPermissions::class)->allows('assets.manage');
        $renderer = fn () => app(\App\Services\AssetQrRenderer::class);
        return $table->columns([...$table->getColumns(),
            \Filament\Tables\Columns\TextColumn::make('qr_status')->label(__('core.qr_status'))->state(fn ($record) => \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->first()?->revoked_at ? __('core.revoked') : (\App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->exists() ? __('core.generated') : __('core.not_generated'))),
        ])->recordActions([
            \Filament\Actions\EditAction::make(),
            \Filament\Actions\Action::make('generateQr')->label(__('core.generate_qr'))->visible(fn ($record) => $manage() && $record->is_active && !\App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNotNull('revoked_at')->exists())->action(function ($record) {
                app(\App\Services\AssetQrService::class)->issue($record);
                \Filament\Notifications\Notification::make()->title(__('core.qr_ready'))->success()->send();
            }),
            \Filament\Actions\Action::make('previewQr')->label(__('core.view_qr'))->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->modalHeading(__('core.asset_qr'))->modalContent(fn ($record) => view('inspectra.qr-preview',['svg'=>$renderer()->render($record)]))->modalSubmitAction(false),
            \Filament\Actions\Action::make('printQrLabel')->label(__('core.print_label'))->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->schema(static::labelFields())->action(fn ($record, array $data) => static::downloadLabels([$record], $data)),
            \Filament\Actions\Action::make('revokeQr')->label(__('core.revoke_qr'))->color('danger')->requiresConfirmation()->visible(fn ($record) => $manage() && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNull('revoked_at')->exists())->action(fn ($record) => app(\App\Services\AssetQrService::class)->revoke($record)),
            \Filament\Actions\Action::make('regenerateQr')->label(__('core.regenerate_qr'))->color('warning')->requiresConfirmation()->modalDescription(__('core.old_printed_labels_will_stop_working'))->visible(fn ($record) => $manage() && $record->is_active && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->exists())->action(fn ($record) => app(\App\Services\AssetQrService::class)->regenerate($record)),
            ...array_map(fn ($format) => \Filament\Actions\Action::make('downloadQr'.strtoupper($format))->label(__('core.download').' '.strtoupper($format))->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->action(function ($record) use ($format,$renderer) {
                $bytes = $renderer()->render($record,$format);
                return response()->streamDownload(fn () => print($bytes),'inspectra-'.$record->id.'.'.$format,['Content-Type'=>$format === 'svg' ? 'image/svg+xml' : 'image/png','Cache-Control'=>'no-store']);
            }), ['svg','png']),
        ])->toolbarActions([
            \Filament\Actions\BulkAction::make('printQrLabels')->label(__('core.print_qr_labels'))->visible($manage)->schema(static::labelFields())->action(fn (\Illuminate\Database\Eloquent\Collection $records, array $data) => static::downloadLabels($records, $data)),
            \Filament\Actions\BulkAction::make('generateQrBulk')->label(__('core.generate_qr'))->visible($manage)->requiresConfirmation()->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                app(\App\Tenancy\TenantPermissions::class)->authorize('assets.manage');
                $count=0;
                foreach ($records as $record) { if (!$record->is_active || \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNotNull('revoked_at')->exists()) continue; app(\App\Services\AssetQrService::class)->issue($record); $count++; }
                \Filament\Notifications\Notification::make()->title($count.' active assets processed')->success()->send();
            })->deselectRecordsAfterCompletion(),
        ]);
    }
    private static function labelFields(): array {
        return [\Filament\Forms\Components\Select::make('size')->label(__('core.size'))->options(\App\Services\AssetQrLabels::sizes())->default('40x50')->required(),
            \Filament\Forms\Components\Toggle::make('single_page')->label(__('core.label_sized_paper_one_label_per_page'))->default(false)];
    }
    private static function downloadLabels(iterable $records, array $data): \Symfony\Component\HttpFoundation\StreamedResponse {
        $html = app(\App\Services\AssetQrLabels::class)->render($records, $data['size'] ?? '40x50', (bool)($data['single_page'] ?? false));
        return response()->streamDownload(fn () => print($html), 'inspectra-labels.html', ['Content-Type'=>'text/html; charset=UTF-8','Cache-Control'=>'no-store']);
    }
    public static function getPages(): array { return ['index'=>Pages\ListAssets::route('/'), 'create'=>Pages\CreateAsset::route('/create'), 'edit'=>Pages\EditAsset::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.asset'); }
    public static function getPluralModelLabel(): string { return __('core.assets'); }
    public static function getNavigationLabel(): string { return __('core.asset_registry'); }
}
