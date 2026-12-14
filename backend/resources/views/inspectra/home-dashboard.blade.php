<x-filament-widgets::widget>
    <div class="space-y-4 inspectra-overview">
        <x-filament::section icon="heroicon-o-building-office-2" icon-color="primary">
            <x-slot name="heading">{{ __('dashboard.welcome', ['name'=>$overview['name']]) }}</x-slot>
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-base font-semibold break-words">{{ $overview['workspace'] }}</p>
                <x-filament::badge color="primary">{{ $overview['role'] }}</x-filament::badge>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-300 mt-2">{{ $overview['description'] }}</p>
        </x-filament::section>
        @if(!$overview['enabled'])
            <x-filament::section icon="heroicon-o-lock-closed">{{ __('dashboard.feature_unavailable') }}</x-filament::section>
        @elseif($overview['metrics'])
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-semibold">{{ __('dashboard.overview') }}</h2>
                    @if($overview['taskScope'])<span class="text-sm text-gray-600 dark:text-gray-300">{{ $overview['taskScope'] }}</span>@endif
                </div>
                <div class="inspectra-metric-grid">
                    @foreach($overview['metrics'] as $metric)
                        <x-filament::section :icon="$metric['icon']" :icon-color="$metric['tone']">
                            <p class="inspectra-metric-label">{{ $metric['label'] }}</p>
                            <p class="inspectra-metric-value" data-metric="{{ $metric['key'] }}">{{ \App\Support\Ui\LocaleFormat::number($metric['value']) }}</p>
                        </x-filament::section>
                    @endforeach
                </div>
            </div>
        @else
            <x-filament::section>{{ __('dashboard.no_metrics') }}</x-filament::section>
        @endif
        @if($overview['showRecent'])
            <x-filament::section icon="heroicon-o-clock" icon-color="primary">
                <x-slot name="heading">{{ __('dashboard.next_tasks') }}</x-slot>
                <p class="text-sm text-gray-600 dark:text-gray-300 mb-3">{{ __('dashboard.next_tasks_help') }}</p>
                @forelse($overview['recent'] as $task)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3 border-b border-gray-200 dark:border-gray-700">
                        <div class="min-w-0"><p class="font-semibold break-words">{{ $task['name'] ?? __('dashboard.asset_unavailable') }}</p><p class="text-sm text-gray-600 dark:text-gray-300">{{ $task['code'] }} · {{ $task['due'] }}</p></div>
                        <x-filament::badge :color="$task['status']==='submitted'?'warning':'primary'">{{ \App\Support\Ui\InspectionManagementLabels::state($task['status']) }}</x-filament::badge>
                    </div>
                @empty
                    <x-inspectra.empty-state :message="__('dashboard.no_next_tasks')" />
                @endforelse
            </x-filament::section>
        @endif
        @if($links)
            <x-filament::section icon="heroicon-o-squares-2x2" icon-color="primary">
                <x-slot name="heading">{{ __('dashboard.quick_access') }}</x-slot>
                <div class="flex flex-wrap gap-2">
                    @foreach($links as $link)
                        <x-filament::button tag="a" :href="$link['url']" :icon="$link['icon']" color="gray">{{ $link['label'] }}</x-filament::button>
                    @endforeach
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>
