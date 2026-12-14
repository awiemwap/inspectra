<x-filament-panels::page>
    <div @if($automatic) wire:poll.10s.visible @endif class="space-y-5">
        <x-filament::section>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 font-semibold text-primary-600 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-o-signal" class="h-5 w-5"/>
                        {{ $automatic ? __('operations.live') : __('operations.paused') }}
                    </div>
                    <p class="mt-1 text-sm text-gray-500">{{ __('operations.refreshed') }}: {{ \Carbon\CarbonImmutable::parse($to,'UTC')->setTimezone($tz)->format('d M Y H:i:s') }} ({{ $tz }})</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="text-sm font-medium" for="op-days">{{ __('operations.period') }}</label>
                    <select id="op-days" wire:model.live="days" class="rounded-xl border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                        @foreach([1,7,30] as $day)<option value="{{ $day }}">{{ $day===1 ? __('operations.today') : __('operations.days',['days'=>$day]) }}</option>@endforeach
                    </select>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model.live="automatic" class="rounded border-gray-400 text-primary-600">{{ __('operations.auto_refresh') }}</label>
                    <x-filament::button icon="heroicon-o-arrow-path" color="gray" wire:click="$refresh" wire:loading.attr="disabled">{{ __('field.reload') }}</x-filament::button>
                </div>
            </div>
            <p class="mt-3 text-xs text-gray-500">{{ __('operations.live_help') }}</p>
        </x-filament::section>

        @if($offlinePending !== null)
            <x-filament::section>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xl font-bold">{{ $offlinePending }} · {{ __('offline.pending') }}</p>
                        <p class="text-sm text-gray-500">{{ __('offline.disclaimer') }}</p>
                    </div>
                    <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Pages\OfflineReview::getUrl()" icon="heroicon-o-cloud-arrow-up">{{ __('offline.title') }}</x-filament::button>
                </div>
            </x-filament::section>
        @endif
        @if($patrolAllowed)
        <x-filament::section>
            <x-slot name="heading">{{ __('field.patrol') }}</x-slot>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                @foreach(['active'=>'heroicon-o-play-circle','completed'=>'heroicon-o-check-circle','expired'=>'heroicon-o-clock','cancelled'=>'heroicon-o-x-circle','checkpoints'=>'heroicon-o-map-pin'] as $metric=>$icon)
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <x-filament::icon :icon="$icon" class="mb-2 h-6 w-6 text-primary-600 dark:text-primary-400"/>
                        <p class="text-2xl font-bold tabular-nums">{{ number_format($pStats[$metric]) }}</p>
                        <p class="text-sm text-gray-500">{{ __('operations.'.$metric) }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500">{{ __('operations.patrol_period') }}</p>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[660px] text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"><tr>
                        <th class="p-3">{{ __('inspection-management.inspector') }}</th><th class="p-3">{{ __('operations.started') }}</th><th class="p-3">{{ __('operations.deadline') }}</th><th class="p-3">{{ __('operations.finished') }}</th><th class="p-3">{{ __('operations.progress') }}</th><th class="p-3">{{ __('inspection-management.status') }}</th><th class="p-3">{{ __('field.detail') }}</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($patrols as $p)
                        <tr wire:key="patrol-{{ $p->id }}">
                            <td class="p-3 font-semibold">{{ $p->name }}</td>
                            @foreach([$p->started_at,$p->deadline_at,$p->finished_at] as $when)<td class="p-3 whitespace-nowrap">{{ $when ? \Carbon\CarbonImmutable::parse($when,'UTC')->setTimezone($tz)->format('d M H:i:s') : '—' }}</td>@endforeach
                            <td class="p-3"><div class="flex min-w-20 items-center gap-2"><div class="h-2 w-16 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700"><div class="h-full bg-primary-500" style="width:{{ $p->expected>0?min(100,max(0,round(100*$p->position/$p->expected))):0 }}%"></div></div>{{ $p->position }}/{{ $p->expected }}</div></td>
                            <td class="p-3"><x-filament::badge :color="match($p->status){'completed'=>'success','active'=>'primary','expired'=>'warning',default=>'gray'}">{{ __('operations.'.$p->status) }}</x-filament::badge></td>
                            <td class="p-3"><x-filament::button size="sm" color="gray" icon="heroicon-o-eye" wire:click="openPatrol('{{ $p->id }}')">{{ __('field.detail') }}</x-filament::button></td>
                        </tr>
                    @empty<tr><td colspan="7" class="p-5 text-center text-sm text-gray-500">{{ __('field.no_patrols') }}</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ __('operations.latest_limit') }}</p>
        </x-filament::section>
        @if($selectedRun)
        <x-filament::section>
            <x-slot name="heading">{{ __('field.checked') }}</x-slot>
            <div class="flex flex-wrap gap-2">
                <x-filament::button color="gray" icon="heroicon-o-photo" wire:click="togglePhotos">{{ $showPhotos?__('operations.hide_photos'):__('operations.show_photos') }}</x-filament::button>
                <x-filament::button color="gray" icon="heroicon-o-x-mark" wire:click="closePatrol">{{ __('field.close') }}</x-filament::button>
            </div>
            <div class="mt-3 grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                @forelse($checks as $c)
                <div wire:key="check-{{ $selectedRun->id }}-{{ $c->position }}" class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <p class="font-semibold">{{ $c->position+1 }}. {{ $c->code }} · {{ $c->name }}</p>
                    <p class="text-sm text-gray-500">{{ \Carbon\CarbonImmutable::parse($c->received_at,'UTC')->setTimezone($tz)->format('d M Y H:i:s') }}</p>
                    <p class="mt-2 text-sm">{{ __('field.distance') }}: {{ $c->distance_meters }} m · {{ __('field.accuracy') }}: {{ $c->accuracy_meters }} m</p>
                    <p class="text-sm text-gray-500">{{ __('operations.coordinates') }}: {{ $c->latitude }}, {{ $c->longitude }}</p>
                    @if(!empty($c->photo_data))<img loading="lazy" class="mt-2 max-h-48 rounded-lg object-contain" src="data:image/jpeg;base64,{{ $c->photo_data }}" alt="{{ __('operations.evidence') }}">
                    @elseif((int)$c->photo_bytes>0)<p class="mt-2 text-xs text-gray-500">{{ __('operations.photo_available') }}</p>
                    @elseif($c->photo_deleted_at)<p class="mt-2 text-xs text-gray-500">{{ __('field.photo_deleted') }}</p>@endif
                </div>
                @empty <p class="text-sm text-gray-500">{{ __('field.no_checks') }}</p>@endforelse
            </div>
        </x-filament::section>
        @endif
        @else<x-filament::section><p class="text-sm text-gray-500">{{ __('operations.patrol_unavailable') }}</p></x-filament::section>@endif

        @if($inspectionAllowed)
        <x-filament::section>
            <x-slot name="heading">{{ __('operations.inspection_activity') }}</x-slot>
            <div class="mb-4 flex flex-wrap items-center gap-3">
                <label for="ops-category" class="text-sm font-medium">{{ __('operations.category') }}</label>
                <select id="ops-category" wire:model.live="inspectionCategory" class="rounded-xl border border-gray-300 bg-white p-2 text-sm dark:border-gray-700 dark:bg-gray-900">
                    <option value="">{{ __('operations.all_categories') }}</option>
                    @foreach($categories as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
                @foreach(['in_progress'=>'heroicon-o-play-circle','latest'=>'heroicon-o-clipboard-document-list','approved'=>'heroicon-o-check-badge','awaiting'=>'heroicon-o-clock','returned'=>'heroicon-o-arrow-uturn-left','attention'=>'heroicon-o-exclamation-triangle'] as $metric=>$icon)
                    <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                        <x-filament::icon :icon="$icon" class="mb-2 h-6 w-6 text-primary-600 dark:text-primary-400"/>
                        <p class="text-2xl font-bold tabular-nums">{{ number_format($iStats[$metric]) }}</p>
                        <p class="text-sm text-gray-500">{{ __('operations.'.$metric) }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-3 text-xs text-gray-500">{{ __('operations.inspection_period') }}</p>
            <h3 class="mt-4 font-semibold">{{ __('operations.ongoing') }}</h3>
            <div class="mt-2 grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                @forelse($ongoing as $i)
                <div class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"><p class="text-sm font-semibold">{{ $i->code }} · {{ $i->name }}</p><p class="text-xs text-gray-500">{{ $i->type }} · {{ $i->inspector }} · {{ \Carbon\CarbonImmutable::parse($i->started_at,'UTC')->setTimezone($tz)->format('d M H:i:s') }}</p></div>
                @empty <p class="text-sm text-gray-500">{{ __('operations.no_ongoing') }}</p>@endforelse
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ __('operations.ongoing_limit') }}</p>
            <h3 class="mt-4 font-semibold">{{ __('operations.latest') }}</h3>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[720px] text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 dark:border-gray-700 dark:bg-gray-900"><tr><th class="p-3">{{ __('core.asset') }}</th><th class="p-3">{{ __('inspection-management.inspector') }}</th><th class="p-3">{{ __('operations.submitted_at') }}</th><th class="p-3">{{ __('inspection-management.status') }}</th><th class="p-3">{{ __('operations.outcome') }}</th><th class="p-3">{{ __('field.detail') }}</th></tr></thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse($inspections as $i)
                        <tr wire:key="inspection-{{ $i->task_id }}">
                            <td class="p-3"><p class="font-semibold">{{ $i->code }} · {{ $i->name }}</p><p class="text-xs text-gray-500">{{ $i->type }}</p></td>
                            <td class="p-3">{{ $i->inspector }}</td>
                            <td class="p-3 whitespace-nowrap">{{ \Carbon\CarbonImmutable::parse($i->submitted_at,'UTC')->setTimezone($tz)->format('d M H:i:s') }}</td>
                            <td class="p-3"><x-filament::badge :color="$i->decision==='approve'?'success':($i->decision==='return'?'warning':'gray')">{{ __('operations.'.($i->decision==='approve'?'approved':($i->decision==='return'?'returned':'awaiting'))) }}</x-filament::badge></td>
                            <td class="p-3"><p>{{ __('operations.'.$i->outcome['result']) }}</p><p class="text-xs text-gray-500">{{ __('operations.pass_fail_na') }}: {{ $i->outcome['pass']??'—' }}/{{ $i->outcome['fail']??'—' }}/{{ $i->outcome['na']??'—' }}</p></td>
                            <td class="p-3"><x-filament::button size="sm" color="gray" tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('result',['record'=>$i->task_id])" icon="heroicon-o-eye">{{ __('field.detail') }}</x-filament::button></td>
                        </tr>
                    @empty<tr><td colspan="6" class="p-5 text-center text-sm text-gray-500">{{ __('operations.no_inspections') }}</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-500">{{ __('operations.latest_limit') }} · {{ __('operations.outcome_notice') }}</p>
        </x-filament::section>
        @else<x-filament::section><p class="text-sm text-gray-500">{{ __('operations.inspection_unavailable') }}</p></x-filament::section>@endif
    </div>
</x-filament-panels::page>
