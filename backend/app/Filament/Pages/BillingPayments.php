<?php

namespace App\Filament\Pages;

use App\Services\Saas\{BillingService,PlanCatalog};
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class BillingPayments extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';
    protected static ?int $navigationSort = 30;
    protected static string|\UnitEnum|null $navigationGroup = 'subscription';
    protected string $view='inspectra.billing-payments';
    protected static ?string $slug='billing-payments';
    #[Locked] public int $actor=0;
    #[Locked] public int $invoicePage=1;
    #[Locked] public string $selected='';
    #[Locked] public int $revision=0;
    public string $amount='';
    public string $currency='';
    public string $reference='';
    public string $reason='';
    public bool $verified=false;

    public static function canAccess(): bool { return PlanCatalog::authorized(); }
    public static function getNavigationLabel(): string { return __('inspectra-ui.billing_admin_title'); }
    public function getTitle(): string { return static::getNavigationLabel(); }
    public function mount(): void { abort_unless(static::canAccess(),403); $this->actor=(int)auth()->id(); }
    public function hydrate(): void { abort_unless(static::canAccess() && $this->actor===(int)auth()->id(),403); }
    public function selectInvoice(string $id,int $rev): void
    {
        $this->hydrate();
        // Read the current queue and pin only a visible, matching revision.
        $row=app(BillingService::class)->adminListing($this->invoicePage)['invoices']->firstWhere('id',$id);
        abort_unless($row && $row->status==='review' && (int)$row->revision===$rev,409);
        $this->selected=$id; $this->revision=$rev;
        $this->amount=$this->currency=$this->reference=$this->reason=''; $this->verified=false;
    }
    public function approve(): void
    {
        $this->hydrate();
        app(BillingService::class)->approve($this->selected,$this->revision,$this->amount,$this->currency,$this->reference,$this->verified,$this->reason);
        $this->selected=''; $this->verified=false;
    }
    public function reject(): void
    {
        $this->hydrate();
        app(BillingService::class)->reject($this->selected,$this->revision,$this->reason);
        $this->selected=''; $this->verified=false;
    }
    public function move(int $step): void { $this->hydrate(); $this->selected=''; $this->invoicePage=max(1,min(10000,$this->invoicePage+($step===1?1:-1))); }
    protected function getViewData(): array { $this->hydrate(); return app(BillingService::class)->adminListing($this->invoicePage); }
}
