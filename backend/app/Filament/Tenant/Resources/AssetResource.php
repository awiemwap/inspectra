<?php
namespace App\Filament\Tenant\Resources;
use App\Filament\Tenant\Resources\AssetResource\Pages;
class AssetResource extends AssetBaseResource {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static ?int $navigationSort = 10;
    protected static ?string $model = \App\Models\Asset::class;
    protected static ?string $parentField = 'area_id';
    protected static ?string $parentModel = \App\Models\Area::class;
    protected static ?string $parentRelation = 'area';
    protected static ?string $navigationLabel = 'Asset Registry';
    public static function table(\Filament\Tables\Table $table): \Filament\Tables\Table {
        $table = parent::table($table);
        $manage = fn (): bool => app(\App\Tenancy\TenantPermissions::class)->allows('assets.manage');
        $renderer = fn () => app(\App\Services\AssetQrRenderer::class);
        $owner = fn (): bool => app(\App\Tenancy\TenantPermissions::class)->roleAllows('tenant.settings');
        return $table->filters([\Filament\Tables\Filters\TernaryFilter::make('is_active')->label(__('core.is_active')),
            \Filament\Tables\Filters\SelectFilter::make('category')->label(__('operations.category'))
                ->options(fn()=>\App\Models\AssetCategory::query()->orderBy('name')->pluck('name','id')->all())
                ->query(fn(\Illuminate\Database\Eloquent\Builder $query,array $data)=>$query->when($data['value']??null,fn($q,$id)=>$q->whereHas('type',fn($ty)=>$ty->where('asset_category_id',$id)))),
        ])->columns([...$table->getColumns(),
            \Filament\Tables\Columns\TextColumn::make('qr_status')->label(__('core.qr_status'))->state(fn ($record) => \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->first()?->revoked_at ? __('core.revoked') : (\App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->exists() ? __('core.generated') : __('core.not_generated'))),
        ])->recordActions([\Filament\Actions\ActionGroup::make([
            \Filament\Actions\EditAction::make(),
            \Filament\Actions\Action::make('annualInspectionReport')->label(__('asset-report.annual_title'))->icon('heroicon-o-document-text')
                ->visible(fn()=>\App\Filament\Tenant\Pages\InspectionReportsPage::canAccess())
                ->url(fn($record)=>\App\Filament\Tenant\Pages\InspectionReportsPage::getUrl(['asset'=>$record->id])),
            \Filament\Actions\Action::make('generateQr')->label(__('core.generate_qr'))->icon('heroicon-o-qr-code')->visible(fn ($record) => $manage() && $record->is_active && !\App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNotNull('revoked_at')->exists())->action(function ($record) {
                app(\App\Services\AssetQrService::class)->issue($record);
                \Filament\Notifications\Notification::make()->title(__('core.qr_ready'))->success()->send();
            }),
            \Filament\Actions\Action::make('previewQr')->label(__('core.view_qr'))->icon('heroicon-o-eye')->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->modalHeading(__('core.asset_qr'))->modalContent(fn ($record) => view('inspectra.qr-preview',['label'=>app(\App\Services\AssetQrLabels::class)->preview($record)]))->modalSubmitAction(false),
            \Filament\Actions\Action::make('printQrLabel')->label(__('core.print_label'))->icon('heroicon-o-printer')->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->schema(static::labelFields())->action(fn ($record, array $data) => static::downloadLabels([$record], $data)),
            \Filament\Actions\Action::make('revokeQr')->label(__('core.revoke_qr'))->icon('heroicon-o-x-circle')->color('danger')->requiresConfirmation()->visible(fn ($record) => $manage() && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNull('revoked_at')->exists())->action(fn ($record) => app(\App\Services\AssetQrService::class)->revoke($record)),
            \Filament\Actions\Action::make('regenerateQr')->label(__('core.regenerate_qr'))->icon('heroicon-o-arrow-path')->color('warning')->requiresConfirmation()->modalDescription(__('core.old_printed_labels_will_stop_working'))->visible(fn ($record) => $manage() && $record->is_active && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->exists())->action(fn ($record) => app(\App\Services\AssetQrService::class)->regenerate($record)),
            \Filament\Actions\Action::make('enablePublicQr')->label(__('core.public_qr_enable'))->icon('heroicon-o-globe-alt')
                ->visible(fn ($record) => $owner() && $manage() && config('inspectra-public-qr.enabled') === true && $record->is_active && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNull('revoked_at')->where('public_enabled',false)->exists())
                ->requiresConfirmation()->modalDescription(__('core.public_qr_enable_confirm'))->action(function ($record) {
                    app(\App\Services\AssetQrService::class)->setPublic($record,true);
                    \Filament\Notifications\Notification::make()->title(__('core.public_qr_status_on'))->success()->send();
                }),
            \Filament\Actions\Action::make('disablePublicQr')->label(__('core.public_qr_disable'))->icon('heroicon-o-lock-closed')
                ->visible(fn ($record) => $owner() && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->where('public_enabled',true)->exists())
                ->requiresConfirmation()->action(function ($record) {
                    app(\App\Services\AssetQrService::class)->setPublic($record,false);
                    \Filament\Notifications\Notification::make()->title(__('core.public_qr_status_off'))->success()->send();
                }),
            \Filament\Actions\Action::make('enablePublicResults')->label(__('core.public_qr_results_enable'))->icon('heroicon-o-chart-bar-square')
                ->visible(fn ($record) => $owner() && $manage() && config('inspectra-public-qr.enabled') === true && $record->is_active && app(\App\Services\Saas\CommercialGate::class)->allows('inspections.execute','read') && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNull('revoked_at')->where('public_enabled',true)->where('public_results_enabled',false)->exists())
                ->requiresConfirmation()->modalDescription(__('core.public_qr_results_confirm'))->action(function ($record) {
                    app(\App\Services\AssetQrService::class)->setPublicResults($record,true);
                    \Filament\Notifications\Notification::make()->title(__('core.public_qr_results_on'))->success()->send();
                }),
            \Filament\Actions\Action::make('disablePublicResults')->label(__('core.public_qr_results_disable'))->icon('heroicon-o-lock-closed')
                ->visible(fn ($record) => $owner() && \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->where('public_results_enabled',true)->exists())
                ->requiresConfirmation()->action(function ($record) {
                    app(\App\Services\AssetQrService::class)->setPublicResults($record,false);
                    \Filament\Notifications\Notification::make()->title(__('core.public_qr_results_off'))->success()->send();
                }),
            ...array_map(fn ($format) => \Filament\Actions\Action::make('downloadQr'.strtoupper($format))->label(__('core.download').' '.strtoupper($format))->icon('heroicon-o-arrow-down-tray')->visible(fn ($record) => $manage() && $record->is_active && $renderer()->identity($record) !== null)->action(function ($record) use ($format,$renderer) {
                $bytes = $renderer()->render($record,$format);
                return response()->streamDownload(fn () => print($bytes),'inspectra-'.$record->id.'.'.$format,['Content-Type'=>$format === 'svg' ? 'image/svg+xml' : 'image/png','Cache-Control'=>'no-store']);
            }), ['svg','png']),
        ])->label(__('core.asset_actions'))->icon('heroicon-o-ellipsis-vertical')->size(\Filament\Support\Enums\Size::Small)->color('gray')->button()->extraAttributes(['class'=>'inspectra-asset-row-actions'])])->toolbarActions([
            \Filament\Actions\BulkAction::make('printQrLabels')->label(__('core.print_qr_labels'))->visible($manage)->schema(static::labelFields())->action(fn (\Illuminate\Database\Eloquent\Collection $records, array $data) => static::downloadLabels($records, $data)),
            \Filament\Actions\BulkAction::make('generateQrBulk')->label(__('core.generate_qr'))->visible($manage)->requiresConfirmation()->action(function (\Illuminate\Database\Eloquent\Collection $records) {
                app(\App\Tenancy\TenantPermissions::class)->authorize('assets.manage');
                $count=0;
                foreach ($records as $record) { if (!$record->is_active || \App\Models\AssetQrIdentity::query()->where('asset_id',$record->id)->whereNotNull('revoked_at')->exists()) continue; app(\App\Services\AssetQrService::class)->issue($record); $count++; }
                \Filament\Notifications\Notification::make()->title($count.' active assets processed')->success()->send();
            })->deselectRecordsAfterCompletion(),
            \Filament\Actions\BulkActionGroup::make([
                ...array_map(fn($mode)=>\Filament\Actions\BulkAction::make('publicBatch_'.$mode)
                    ->label(match($mode){'enable'=>__('operations.bulk_enable'),'results'=>__('operations.bulk_results'),'disable_results'=>__('operations.bulk_disable_results'),'disable'=>__('operations.bulk_disable')})->visible($owner)->requiresConfirmation()
                    ->modalDescription(match($mode){'enable'=>__('operations.confirm_enable'),'results'=>__('operations.confirm_results'),'disable_results'=>__('operations.confirm_disable_results'),'disable'=>__('operations.confirm_disable')})
                    ->action(function(\Illuminate\Database\Eloquent\Collection $records)use($mode){
                        $count=app(\App\Services\BulkPublicQr::class)->change($records->modelKeys(),$mode);
                        \Filament\Notifications\Notification::make()->title(__('operations.batch_saved',['count'=>$count]))->success()->send();
                    })->deselectRecordsAfterCompletion(),['enable','results','disable_results','disable']),
                \Filament\Actions\BulkAction::make('publicBatchCards')->label(__('operations.public_cards'))->visible($owner)
                    ->action(fn(\Illuminate\Database\Eloquent\Collection $records)=>app(\App\Services\BulkPublicQr::class)->cards($records->modelKeys())),
                \Filament\Actions\BulkAction::make('publicBatchLinks')->label(__('operations.public_links'))->visible($owner)
                    ->action(fn(\Illuminate\Database\Eloquent\Collection $records)=>app(\App\Services\BulkPublicQr::class)->links($records->modelKeys())),
                \Filament\Actions\BulkAction::make('publicBatchHistory')->label(__('operations.public_history'))->visible($owner)
                    ->action(fn(\Illuminate\Database\Eloquent\Collection $records)=>app(\App\Services\BulkPublicQr::class)->history($records->modelKeys())),
            ])->label(__('operations.share_bulk'))->icon('heroicon-o-share')->visible($owner),
        ]);
    }
    private static function labelFields(): array {
        return [\Filament\Forms\Components\Select::make('size')->prefixIcon('heroicon-o-arrows-pointing-out')->label(__('core.size'))->options(\App\Services\AssetQrLabels::sizes())->default('50x70')->required(),
            \Filament\Forms\Components\Toggle::make('single_page')->label(__('core.label_sized_paper_one_label_per_page'))->default(false)];
    }
    private static function downloadLabels(iterable $records, array $data): \Symfony\Component\HttpFoundation\StreamedResponse {
        $html = app(\App\Services\AssetQrLabels::class)->render($records, $data['size'] ?? '50x70', (bool)($data['single_page'] ?? false));
        return response()->streamDownload(fn () => print($html), 'inspectra-labels.html', ['Content-Type'=>'text/html; charset=UTF-8','Cache-Control'=>'no-store']);
    }
    public static function getPages(): array { return ['index'=>Pages\ListAssets::route('/'), 'create'=>Pages\CreateAsset::route('/create'), 'edit'=>Pages\EditAsset::route('/{record}/edit')]; }

    public static function getModelLabel(): string { return __('core.asset'); }
    public static function getPluralModelLabel(): string { return __('core.assets'); }
    public static function getNavigationLabel(): string { return __('core.asset_registry'); }
}
