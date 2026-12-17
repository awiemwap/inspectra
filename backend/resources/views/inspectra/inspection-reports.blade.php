<x-filament-panels::page>
    <div class="space-y-5">
        <x-filament::section>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold">{{ __('asset-report.title') }}</h2>
                    <p class="text-sm text-gray-500">{{ __('asset-report.scope_help') }}</p>
                </div>
                <div>
                    <label for="report-category" class="text-sm font-semibold">{{ __('operations.category') }}</label>
                    <select id="report-category" wire:model.live="category" class="block w-full rounded-xl border border-gray-300 bg-white p-2 dark:border-gray-700 dark:bg-gray-900">
                        <option value="">{{ __('operations.all_categories') }}</option>
                        @foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-gray-300 p-4 dark:border-gray-700">
                    <p class="text-sm text-gray-500">{{ __('asset-report.active_total') }}</p>
                    <p class="text-3xl font-bold tabular-nums">{{ $stats['total'] }}</p>
                </div>
                <div class="rounded-xl border border-danger-400 bg-danger-50 p-4 dark:bg-gray-900">
                    <p class="text-sm text-danger-700 dark:text-danger-400">{{ __('asset-report.attention') }}</p>
                    <p class="text-3xl font-bold text-danger-700 tabular-nums dark:text-danger-400">{{ $stats['attention'] }}</p>
                </div>
                <div class="rounded-xl border border-success-400 p-4 dark:border-success-700">
                    <p class="text-sm text-gray-500">{{ __('asset-report.no_failed') }}</p>
                    <p class="text-3xl font-bold tabular-nums text-success-700 dark:text-success-400">{{ $stats['no_failed'] }}</p>
                </div>
                <div class="rounded-xl border border-amber-400 p-4">
                    <p class="text-sm text-gray-500">{{ __('asset-report.unknown') }}</p>
                    <p class="text-3xl font-bold tabular-nums">{{ $stats['never']+$stats['not_scored']+$stats['unavailable'] }}</p>
                    <p class="text-xs text-gray-500">{{ __('asset-report.never') }}: {{ $stats['never'] }}</p>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">{{ __('asset-report.disclaimer') }} · {{ $asOf }} {{ $tz }}</p>
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('asset-report.pending_title') }} ({{ $pending['count'] }})</x-slot>
            <p class="mb-3 text-sm text-gray-500">{{ __('asset-report.pending_help') }}</p>
            <div class="space-y-2">
                @forelse($pending['rows'] as $entry)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-300 p-3 dark:border-gray-700">
                        <div><p class="font-semibold">{{ $entry['code'] }} · {{ $entry['name'] }}</p><p class="text-sm text-gray-500">{{ $entry['date'] }} · {{ __('asset-report.failed_items') }}: {{ $entry['fail'] }}</p></div>
                        @if($entry['can_review'])
                            <x-filament::button tag="a" href="{{ \App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('review',['record'=>$entry['task_id']]) }}" icon="heroicon-o-clipboard-document-check">{{ __('inspection-management.review_inspection') }}</x-filament::button>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-gray-500">{{ __('asset-report.empty') }}</p>
                @endforelse
            </div>
            @if($pending['count']>50)
                <p class="mt-2 text-sm text-gray-500">{{ __('asset-report.pending_limit') }}</p>
                <x-filament::button tag="a" href="{{ \App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index') }}">{{ __('inspection-management.inspection_tasks') }}</x-filament::button>
            @endif
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('asset-report.unfit_title') }}</x-slot>
            <form method="POST" action="{{ route('inspectra.inspection-reports.download',['tenant'=>\Filament\Facades\Filament::getTenant()->getKey()]) }}" target="_blank" class="mb-4 flex flex-wrap gap-2">
                @csrf
                <input type="hidden" name="mode" value="unfit">
                <input type="hidden" name="category" value="{{ $category }}">
                @if($canExcel)<x-filament::button type="submit" name="format" value="xlsx" icon="heroicon-o-table-cells">{{ __('asset-report.excel') }}</x-filament::button>@endif
                @if($canPdf)<x-filament::button type="submit" name="format" value="pdf" icon="heroicon-o-document-arrow-down">{{ __('asset-report.pdf') }}</x-filament::button>@endif
                @if($canPrint)<x-filament::button type="submit" name="format" value="print" color="gray" icon="heroicon-o-printer">{{ __('asset-report.print') }}</x-filament::button>@endif
            </form>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[780px] text-start text-sm">
                    <thead class="bg-gray-100 dark:bg-gray-800">
                        <tr><th class="p-3">{{ __('asset-report.asset') }}</th><th class="p-3">{{ __('asset-report.type') }}</th><th class="p-3">{{ __('asset-report.location') }}</th><th class="p-3">{{ __('asset-report.date') }}</th><th class="p-3">{{ __('asset-report.failed_items') }}</th><th class="p-3">{{ __('asset-report.open_findings') }}</th><th class="p-3">{{ __('asset-report.notes') }}</th><th class="p-3">{{ __('asset-report.detail') }}</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse($rows as $row)
                        <tr>
                            <td class="p-3"><p class="font-semibold">{{ $row['code'] }}</p>{{ $row['name'] }}</td>
                            <td class="p-3">{{ $row['type'] }}</td><td class="p-3">{{ $row['location'] }}</td><td class="p-3">{{ $row['date'] }}</td>
                            <td class="p-3 text-danger-600 font-semibold">{{ $row['fail'] }}</td><td class="p-3">{{ $row['open_findings'] }}</td><td class="p-3">{{ $row['notes'] }}</td>
                            <td class="p-3"><x-filament::button tag="a" color="gray" href="{{ \App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('result',['record'=>$row['task_id']]) }}">{{ __('asset-report.detail') }}</x-filament::button></td>
                        </tr>
                        @empty<tr><td colspan="8" class="p-4 text-center text-gray-500">{{ __('asset-report.empty') }}</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3 flex items-center justify-between gap-2">
                <span class="text-sm">{{ __('asset-report.page',['page'=>$reportPage]) }}</span>
                <div class="flex gap-2">
                    @if($reportPage>1)<x-filament::button wire:click="previous" color="gray">{{ __('core.public_qr_previous') }}</x-filament::button>@endif
                    @if($more)<x-filament::button wire:click="next" color="gray">{{ __('core.public_qr_next') }}</x-filament::button>@endif
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ __('asset-report.repair_help') }}</p>
            @if(\App\Filament\Tenant\Resources\InspectionFollowUpResource::canAccess())
                <x-filament::button tag="a" href="{{ \App\Filament\Tenant\Resources\InspectionFollowUpResource::getUrl('index') }}" icon="heroicon-o-wrench-screwdriver" color="gray">{{ __('followup.title') }}</x-filament::button>
            @endif
        </x-filament::section>
        <x-filament::section>
            <x-slot name="heading">{{ __('asset-report.annual_title') }}</x-slot>
            <p class="mb-4 text-sm text-gray-500">{{ __('asset-report.annual_help') }}</p>
            <form method="POST" action="{{ route('inspectra.inspection-reports.download',['tenant'=>\Filament\Facades\Filament::getTenant()->getKey()]) }}" target="_blank" class="space-y-3">
                @csrf
                <input type="hidden" name="mode" value="annual">
                <input type="hidden" name="category" value="{{ $category }}">
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="block text-sm">{{ __('asset-report.year') }}<input type="number" name="year" value="{{ $this->year }}" min="2000" max="{{ $currentYear }}" required class="block w-full rounded-lg border border-gray-300 p-2 dark:bg-gray-900"></label>
                    <label class="block text-sm">{{ __('asset-report.asset_code_optional') }}<input type="text" name="asset_code" value="{{ $this->assetCode }}" maxlength="150" class="block w-full rounded-lg border border-gray-300 p-2 dark:bg-gray-900"></label>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($canPrint)<x-filament::button type="submit" name="format" value="print" icon="heroicon-o-printer">{{ __('asset-report.print') }}</x-filament::button>@endif
                    @if($canExcel)<x-filament::button type="submit" name="format" value="xlsx" color="gray" icon="heroicon-o-table-cells">{{ __('asset-report.excel') }}</x-filament::button>@endif
                    @if($canPdf)<x-filament::button type="submit" name="format" value="pdf" color="gray" icon="heroicon-o-document-arrow-down">{{ __('asset-report.pdf') }}</x-filament::button>@endif
                </div>
                @if(!$canPrint&&!$canExcel&&!$canPdf)<p class="text-sm text-gray-500">{{ __('operations.export_denied') }}</p>@endif
            </form>
        </x-filament::section>
    </div>
</x-filament-panels::page>
