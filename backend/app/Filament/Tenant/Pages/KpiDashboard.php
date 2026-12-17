<?php

namespace App\Filament\Tenant\Pages;

use App\Services\DashboardKpi;
use App\Services\PerformanceDashboard;
use App\Services\ReportFilters;
use App\Services\ReportExportToken;
use App\Services\ReportSnapshot;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class KpiDashboard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'monitoring';
    protected string $view = 'inspectra.kpi-dashboard';
    protected static ?string $slug = 'kpi-dashboard';

    // Draft filter input is intentionally untrusted. Only validated applied
    // filters and the current user/tenant identity are kept in locked state.
    public string $from = '';
    public string $to = '';
    public string $area = '';
    public string $areaSearch = '';
    public string $reportType = 'all';
    public string $locationLevel = 'area';

    #[Locked] public string $subject = '';
    #[Locked] public string $appliedFrom = '';
    #[Locked] public string $appliedTo = '';
    #[Locked] public string $appliedArea = '';
    #[Locked] public string $appliedSearch = '';
    #[Locked] public string $appliedReportType = 'all';
    #[Locked] public string $appliedLocationLevel = 'area';

    public static function canAccess(): bool
    {
        return \App\Services\LegacyInspectionModules::available() && app(DashboardKpi::class)->canView();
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
        abort_unless(\App\Services\LegacyInspectionModules::available(),403);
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
        $filters = app(ReportFilters::class)->validate(
            $this->from, $this->to, $this->area, $this->reportType, $this->locationLevel
        );
        $this->appliedFrom = $filters['from'];
        $this->appliedTo = $filters['to'];
        $this->area = $this->appliedArea = $filters['area'];
        $this->reportType = $this->appliedReportType = $filters['report_type'];
        $this->locationLevel = $this->appliedLocationLevel = $filters['location_level'];
        $this->resetValidation();
    }

    public function resetFilters(): void
    {
        $this->guard();
        $this->from = $this->appliedFrom = now('UTC')->startOfMonth()->toDateString();
        $this->to = $this->appliedTo = now('UTC')->toDateString();
        $this->area = $this->appliedArea = '';
        $this->areaSearch = $this->appliedSearch = '';
        $this->reportType = $this->appliedReportType = 'all';
        $this->locationLevel = $this->appliedLocationLevel = 'area';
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

    /**
     * A drill-down changes only the already-authorized current area. Filters
     * are revalidated rather than trusting a row ID in a Livewire action.
     */
    public function focusArea(mixed $area): void
    {
        $this->guard();
        abort_unless(is_string($area) && $area !== '' && $this->appliedLocationLevel === 'area', 403);
        $filters = app(ReportFilters::class)->validate(
            $this->appliedFrom, $this->appliedTo, $area, $this->appliedReportType, $this->appliedLocationLevel
        );
        abort_unless($this->appliedArea === '' || $filters['area'] === $this->appliedArea, 403);

        $this->from = $this->appliedFrom;
        $this->to = $this->appliedTo;
        $this->area = $this->appliedArea = $filters['area'];
        $this->areaSearch = $this->appliedSearch = '';
        $this->reportType = $this->appliedReportType;
        $this->locationLevel = $this->appliedLocationLevel;
        $this->resetValidation();
    }

    protected function getViewData(): array
    {
        $this->guard();
        $service = app(DashboardKpi::class);
        $filters = app(ReportFilters::class);

        $report = app(ReportSnapshot::class)->capture(fn () => app(PerformanceDashboard::class)->report(
            $this->appliedFrom, $this->appliedTo, $this->appliedArea,
            $this->appliedReportType, $this->appliedLocationLevel
        ));
        // Repeatable-read membership could be stale. Re-check after commit.
        $this->guard();

        return [
            'report' => $report,
            'exportScope' => app(ReportExportToken::class)->issue($report['filters'], $report['selection']),
            'areaResults' => $service->areaOptions($this->appliedSearch, $this->appliedArea),
            'reportOptions' => $filters->typeOptions(),
            'levelOptions' => $filters->levelOptions(),
        ];
    }
}
