<?php

namespace App\Filament\Pages;

use App\Services\Saas\CommercialRules;
use App\Services\Saas\PlanCatalog;
use App\Services\Saas\SaasRegistry;
use App\Services\Saas\TenantSubscriptionCatalog;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class TenantSubscriptions extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'subscription';
    protected string $view = 'inspectra.tenant-subscriptions';
    protected static ?string $slug = 'tenant-subscriptions';

    public string $search = '';
    public bool $unmapped = false;
    public string $versionId = '';
    public string $startsAt = '';
    public string $endsAt = '';
    public string $graceEndsAt = '';
    public string $reason = '';
    public string $grantKind = 'feature_override';
    public string $grantKey = '';
    public string $grantMode = '';
    public string $grantAmount = '';
    public string $grantStartsAt = '';
    public string $grantEndsAt = '';
    #[Locked] public ?string $selected = null;
    #[Locked] public int $revision = 0;
    #[Locked] public array $preview = [];
    #[Locked] public string $appliedSearch = '';
    #[Locked] public bool $appliedUnmapped = false;
    #[Locked] public int $tenantPage = 1;
    #[Locked] public int $versionPage = 1;
    #[Locked] public int $grantPage = 1;

    public static function canAccess(): bool { return PlanCatalog::authorized(); }
    public static function getNavigationLabel(): string { return __('inspectra-ui.saas_sub_title'); }
    public function getTitle(): string { return __('inspectra-ui.saas_sub_title'); }
    public function mount(): void { abort_unless(static::canAccess(), 403); }
    public function hydrate(): void { abort_unless(static::canAccess(), 403); }

    private function catalog(): TenantSubscriptionCatalog
    {
        abort_unless(static::canAccess(), 403);
        return app(TenantSubscriptionCatalog::class);
    }

    private function tenantId(): string
    {
        abort_unless($this->selected !== null, 404);
        return $this->selected;
    }

    public function applySearch(): void
    {
        $this->catalog();
        $this->appliedSearch = app(SaasRegistry::class)->text($this->search, 80, 'search', false);
        $this->appliedUnmapped = $this->unmapped;
        $this->tenantPage = 1;
    }

    public function move(string $list, int $step): void
    {
        $catalog = $this->catalog();
        abort_unless(in_array($step, [-1, 1], true), 422);
        $property = match ($list) { 'tenants' => 'tenantPage', 'versions' => 'versionPage', 'grants' => 'grantPage', default => abort(422) };
        $rows = match ($list) {
            'tenants' => $catalog->inventory($this->appliedSearch, $this->appliedUnmapped, $this->tenantPage),
            'versions' => $catalog->published($this->versionPage),
            'grants' => $catalog->detail($this->tenantId(), $this->grantPage)['grants'],
        };
        if ($step === 1 && count($rows) <= 25) return;
        $this->{$property} = max(1, min(100000, $this->{$property} + $step));
    }

    public function selectTenant(string $tenant): void
    {
        $detail = $this->catalog()->detail($tenant);
        $this->selected = $tenant;
        $this->grantPage = 1;
        $sub = $detail['subscription'];
        $this->revision = $sub['revision'] ?? 0;
        $this->versionId = isset($sub['plan_version_id']) ? (string) $sub['plan_version_id'] : '';
        $this->startsAt = $sub['starts_at'] ?? '';
        $this->endsAt = $sub['ends_at'] ?? '';
        $this->graceEndsAt = $sub['grace_ends_at'] ?? '';
        $this->grantKind = 'feature_override';
        $this->grantKey = $this->grantMode = $this->grantAmount = $this->grantStartsAt = $this->grantEndsAt = $this->reason = '';
        $this->preview = [];
        $this->resetValidation();
    }

    public function dryRun(): void
    {
        $this->preview = [];
        $this->preview = $this->catalog()->previewAssignment($this->tenantId(), $this->versionId, $this->startsAt, $this->endsAt, $this->graceEndsAt);
    }

    public function confirmAssignment(): void
    {
        $this->catalog()->assign($this->tenantId(), $this->versionId, $this->startsAt, $this->endsAt, $this->graceEndsAt,
            $this->reason, $this->preview['assignment'] ?? []);
        $this->saved();
    }

    public function change(string $action): void
    {
        $this->catalog()->transition($this->tenantId(), $this->revision, $action, $this->reason,
            ['version_id' => $this->versionId, 'ends_at' => $this->endsAt, 'grace_ends_at' => $this->graceEndsAt]);
        $this->saved();
    }

    public function addGrant(): void
    {
        $this->catalog()->createGrant($this->tenantId(), $this->revision, $this->grantKind, $this->grantKey, $this->grantMode,
            $this->grantAmount, $this->grantStartsAt, $this->grantEndsAt, $this->reason);
        $this->saved();
    }

    public function revoke(int $id): void
    {
        $this->catalog()->revokeGrant($this->tenantId(), $id, $this->reason);
        $this->saved();
    }

    private function saved(): void
    {
        $this->selectTenant($this->tenantId());
        Notification::make()->title(__('inspectra-ui.saas_sub_saved'))->success()->send();
    }

    protected function getViewData(): array
    {
        $catalog = $this->catalog();
        return ['tenants' => $catalog->inventory($this->appliedSearch, $this->appliedUnmapped, $this->tenantPage),
            'versions' => $catalog->published($this->versionPage),
            'detail' => $this->selected === null ? null : $catalog->detail($this->selected, $this->grantPage),
            'usage' => $this->selected === null ? null : app(\App\Services\Saas\UsageSnapshot::class)->admin($this->selected),
            'features' => SaasRegistry::FEATURES, 'quotas' => SaasRegistry::QUOTAS, 'kinds' => CommercialRules::KINDS];
    }
}
