<?php
namespace App\Filament\Tenant\Pages;
use App\Services\Saas\UsageSnapshot;
use App\Tenancy\TenantPermissions;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
final class SubscriptionUsage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-pie';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'subscription';
    protected string $view = 'inspectra.subscription-usage';
    protected static ?string $slug = 'subscription-usage';
    #[Locked] public string $subject = '';
    public static function getNavigationLabel(): string {return __('inspectra-ui.saas_usage');}
    public function getTitle(): string {return static::getNavigationLabel();}
    public static function canAccess(): bool {return app(TenantPermissions::class)->roleAllows('subscription.manage');}
    private function identity(): string {return auth()->id().':'.app(TenantContext::class)->id();}
    public function mount(): void {abort_unless(static::canAccess(),403);$this->subject=$this->identity();}
    public function hydrate(): void {abort_unless(static::canAccess() && $this->subject===$this->identity(),403);}
    protected function getViewData(): array {$this->hydrate();return ['usage'=>app(UsageSnapshot::class)->current()];}
}
