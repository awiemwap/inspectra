<?php

namespace App\Filament\Tenant\Pages;

use App\Services\DashboardKpi;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class KpiDashboard extends Page
{
    protected string $view = 'inspectra.kpi-dashboard';
    protected static ?string $slug = 'kpi-dashboard';

    // Draft filter input is intentionally untrusted. Only validated applied
    // filters and the current user/tenant identity are kept in locked state.
    public string $from = '';
    public string $to = '';
    public string $area = '';
    public string $areaSearch = '';

    #[Locked] public string $subject = '';
    #[Locked] public string $appliedFrom = '';
    #[Locked] public string $appliedTo = '';
    #[Locked] public string $appliedArea = '';
    #[Locked] public string $appliedSearch = '';

    public static function canAccess(): bool
    {
        return app(DashboardKpi::class)->canView();
    }

    public static function getNavigationLabel(): string
    {
        return __('inspectra-ui.kpi_dashboard');
    }

    public function getTitle(): string
    {
        return static::getNavigationLabel();
    }

    private function identity(): string
    {
        return auth()->id().':'.app(DashboardKpi::class)->authorize();
    }

    private function guard(): void
    {
        abort_unless($this->subject === $this->identity(), 403);
    }

    public function mount(): void
    {
        $this->subject = $this->identity();
        $this->from = $this->appliedFrom = now('UTC')->startOfMonth()->toDateString();
        $this->to = $this->appliedTo = now('UTC')->toDateString();
    }

    public function hydrate(): void
    {
        $this->guard();
    }

    public function applyFilters(): void
    {
        $this->guard();
        $filters = app(DashboardKpi::class)->validateFilters($this->from, $this->to, $this->area);
        $this->appliedFrom = $filters['from'];
        $this->appliedTo = $filters['to'];
        $this->area = $this->appliedArea = $filters['area'];
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->guard();
        $this->from = $this->appliedFrom = now('UTC')->startOfMonth()->toDateString();
        $this->to = $this->appliedTo = now('UTC')->toDateString();
        $this->area = $this->appliedArea = '';
        $this->areaSearch = $this->appliedSearch = '';
        $this->resetValidation();
    }

    public function searchAreas(): void
    {
        $this->guard();
        // Validate search input and discard any un-applied area selection.
        // The currently applied filter is retained, even when outside results.
        app(DashboardKpi::class)->areaOptions($this->areaSearch, $this->appliedArea);
        $this->appliedSearch = trim($this->areaSearch);
        $this->area = $this->appliedArea;
        $this->resetValidation('areaSearch');
    }

    protected function getViewData(): array
    {
        $this->guard();
        $service = app(DashboardKpi::class);

        return [
            'report' => $service->report($this->appliedFrom, $this->appliedTo, $this->appliedArea),
            'areaResults' => $service->areaOptions($this->appliedSearch, $this->appliedArea),
        ];
    }
}
