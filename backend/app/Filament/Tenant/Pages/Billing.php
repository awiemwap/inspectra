<?php

namespace App\Filament\Tenant\Pages;

use App\Services\Saas\BillingService;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;

final class Billing extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'subscription';
    protected string $view='inspectra.billing';
    protected static ?string $slug='billing';
    #[Locked] public string $subject='';
    #[Locked] public string $requestKey='';
    #[Locked] public int $revision=0;
    #[Locked] public int $invoicePage=1;
    public string $versionId='';
    public bool $confirmed=false;

    public static function getNavigationLabel(): string { return __('inspectra-ui.billing_title'); }
    public function getTitle(): string { return static::getNavigationLabel(); }
    public static function canAccess(): bool { return app(BillingService::class)->canAccess(); }
    private function identity(): string { return auth()->id().':'.app(TenantContext::class)->id(); }
    public function mount(): void
    {
        abort_unless(static::canAccess(),403);
        $this->subject=$this->identity();
        $this->resetOrder();
    }
    public function hydrate(): void { abort_unless(static::canAccess() && $this->subject===$this->identity(),403); }
    public function resetOrder(): void
    {
        $this->hydrate();
        $data=app(BillingService::class)->listing();
        $this->revision=(int)($data['sub']?->revision ?? 0);
        $this->requestKey=(string)Str::ulid();
        $this->versionId=''; $this->confirmed=false; $this->invoicePage=1;
    }
    public function createInvoice(): void
    {
        $this->hydrate();
        app(BillingService::class)->create($this->versionId,$this->revision,$this->requestKey,$this->confirmed);
        // Keep request key and selection until explicit reset for replay safety.
        $this->confirmed=false; $this->invoicePage=1;
    }
    public function move(int $step): void { $this->hydrate(); $this->invoicePage=max(1,min(10000,$this->invoicePage+($step===1?1:-1))); }
    protected function getViewData(): array { $this->hydrate(); return app(BillingService::class)->listing($this->invoicePage); }
}
