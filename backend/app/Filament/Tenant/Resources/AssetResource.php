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
            \Filament\Tables\Columns\TextColumn::make('qr_status')->label('QR status')->state(fn ($record) => \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->exists() ? 'Generated' : 'Not generated'),
        ])->recordActions([
            \Filament\Actions\EditAction::make(),
            \Filament\Actions\Action::make('generateQr')->label('Generate QR')->visible(fn ($record) => $manage() && $record->is_active)->action(function ($record) {
                app(\App\Services\AssetQrService::class)->issue($record);
                \Filament\Notifications\Notification::make()->title('QR ready')->success()->send();
            }),
            \Filament\Actions\Action::make('previewQr')->label('View QR')->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->modalHeading('Asset QR')->modalContent(fn ($record) => view('inspectra.qr-preview',['svg'=>$renderer()->render($record)]))->modalSubmitAction(false),
            ...array_map(fn ($format) => \Filament\Actions\Action::make('downloadQr'.strtoupper($format))->label('Download '.strtoupper($format))->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->action(function ($record) use ($format,$renderer) {
                $bytes = $renderer()->render($record,$format);
                return response()->streamDownload(fn () => print($bytes),'inspectra-'.$record->id.'.'.$format,['Content-Type'=>$format === 'svg' ? 'image/svg+xml' : 'image/png','Cache-Control'=>'no-store']);
            }), ['svg','png']),
        ])->toolbarActions([
            \Filament\Actions\BulkAction::make('generateQrBulk')->label('Generate QR')->visible($manage)->requiresConfirmation()->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                app(\App\Tenancy\TenantPermissions::class)->authorize('assets.manage');
                $count=0;
                foreach ($records as $record) { if (!$record->is_active) continue; app(\App\Services\AssetQrService::class)->issue($record); $count++; }
                \Filament\Notifications\Notification::make()->title($count.' active assets processed')->success()->send();
            })->deselectRecordsAfterCompletion(),
        ]);
    }
    public static function getPages(): array { return ['index'=>Pages\ListAssets::route('/'), 'create'=>Pages\CreateAsset::route('/create'), 'edit'=>Pages\EditAsset::route('/{record}/edit')]; }
}
