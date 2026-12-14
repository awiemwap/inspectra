<x-filament-panels::page>
    <x-filament::section>
        <div class="grid gap-4 md:grid-cols-2">
            <div><label for="recap-category" class="text-sm font-semibold">{{ __('operations.category') }}</label>
                <select id="recap-category" wire:model.live="category" class="mt-1 block w-full rounded-xl border border-gray-300 bg-white p-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">{{ __('operations.all_categories') }}</option>
                    @foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </div>
            <div><label for="recap-days" class="text-sm font-semibold">{{ __('operations.period') }}</label>
                <select id="recap-days" wire:model.live="days" class="mt-1 block w-full rounded-xl border border-gray-300 bg-white p-2.5 text-sm dark:border-gray-700 dark:bg-gray-900">
                    @foreach([1,7,30,90,365] as $day)<option value="{{ $day }}">{{ $day===1?__('operations.today'):__('operations.days',['days'=>$day]) }}</option>@endforeach
                </select>
            </div>
        </div>
        <p class="mt-3 text-sm text-gray-500">{{ __('operations.asset_count',['count'=>$total]) }}</p>
        @if($canExport)
        <div class="mt-4 flex flex-wrap gap-2">
            <x-filament::button icon="heroicon-o-arrow-down-tray" wire:click="download('assets')" wire:loading.attr="disabled">{{ __('operations.export_assets') }}</x-filament::button>
            @if($canInspectionExport)
                <x-filament::button color="gray" icon="heroicon-o-table-cells" wire:click="download('recap')" wire:loading.attr="disabled">{{ __('operations.export_recap') }}</x-filament::button>
                <x-filament::button color="gray" icon="heroicon-o-document-arrow-down" wire:click="download('history')" wire:loading.attr="disabled">{{ __('operations.export_history') }}</x-filament::button>
            @endif
        </div>
        @else<p class="mt-2 text-sm text-gray-500">{{ __('operations.export_denied') }}</p>@endif
        @error('category')<p class="mt-2 text-sm text-danger-600">{{ $message }}</p>@enderror
        <p class="mt-3 text-xs text-gray-500">{{ __('operations.recap_help') }}</p>
    </x-filament::section>
    <x-filament::section>
        <x-slot name="heading">{{ __('operations.recap') }}</x-slot>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[660px] text-left text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"><tr><th class="p-3">{{ __('core.asset') }}</th><th class="p-3">{{ __('operations.category') }}</th><th class="p-3">{{ __('core.asset_type') }}</th><th class="p-3">{{ __('inspection-management.status') }}</th>
                @if($inspection)<th class="p-3">{{ __('operations.approved') }}</th><th class="p-3">{{ __('operations.attention') }}</th><th class="p-3">{{ __('operations.last_approved') }}</th><th class="p-3">{{ __('operations.outcome') }}</th>@endif</tr></thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($rows as $r)
                        <tr><td class="p-3"><p class="font-semibold">{{ $r['code'] }}</p><p>{{ $r['name'] }}</p></td><td class="p-3">{{ $r['category'] }}</td><td class="p-3">{{ $r['type'] }}</td><td class="p-3"><x-filament::badge :color="$r['active']?'success':'gray'">{{ $r['active']?__('core.active'):__('core.inactive') }}</x-filament::badge></td>
                        @if($inspection)<td class="p-3 tabular-nums">{{ $r['stats']['approved'] }}</td><td class="p-3 tabular-nums">{{ $r['stats']['attention'] }}</td><td class="p-3 whitespace-nowrap">{{ $r['stats']['latest_at']!==''?\Carbon\CarbonImmutable::parse($r['stats']['latest_at'],'UTC')->setTimezone($tz)->format('d M Y H:i'):'—' }}</td><td class="p-3">{{ $r['stats']['latest_result']!==''?__('operations.'.$r['stats']['latest_result']):'—' }}</td>@endif
                        </tr>
                    @empty<tr><td colspan="{{ $inspection?8:4 }}" class="p-5 text-center text-sm text-gray-500">{{ __('operations.no_assets') }}</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-xs text-gray-500">{{ __('operations.preview_limit') }} · {{ $tz }}</p>
    </x-filament::section>
</x-filament-panels::page>
