<x-filament-panels::page>
    <div class="space-y-4">
        <div class="rounded-xl p-4 border border-amber-400 bg-amber-50 dark:bg-gray-900">
            <p class="font-semibold">{{ __('offline.disclaimer') }}</p>
            <p class="mt-2">{{ __('offline.pending') }}: {{ $pending }}</p>
        </div>
        @if(!$selectedReport)
            <div wire:poll.15s class="space-y-2">
                @forelse($rows as $row)
                    <button type="button" wire:click="open('{{ $row->id }}')" class="w-full text-start rounded-xl border border-gray-300 dark:border-gray-700 p-4 hover:bg-gray-100 dark:hover:bg-gray-800">
                        <div class="flex items-center justify-between gap-3">
                            <span class="font-semibold">{{ $row->name }} · {{ $row->kind === 'patrol' ? __('offline.patrol') : __('offline.inspection') }}</span>
                            <span>{{ match($row->status){'pending_review'=>__('offline.pending'),'accepted'=>__('offline.accepted'),'rejected'=>__('offline.rejected'),default=>$row->status} }}</span>
                        </div>
                        <p class="text-sm text-gray-500">{{ $row->received_at }} UTC · {{ $row->id }}</p>
                    </button>
                @empty
                    <p>{{ __('offline.empty') }}</p>
                @endforelse
            </div>
        @else
            <x-filament::button color="gray" wire:click="close">{{ __('offline.back') }}</x-filament::button>
            <div class="rounded-xl border border-gray-300 dark:border-gray-700 p-4 space-y-3">
                <p class="font-semibold">{{ $selectedReport->id }} · {{ $selectedReport->kind === 'patrol' ? __('offline.patrol') : __('offline.inspection') }}</p>
                <p>{{ __('offline.capture') }}: {{ $report['started_at'] }} → {{ $report['finished_at'] }}</p>
                <p>{{ __('offline.receipt') }}: {{ $selectedReport->received_at }} UTC</p>
                @foreach($report['checks'] as $check)
                    <div class="rounded-lg border p-3 space-y-2">
                        <p class="font-semibold">{{ $check['asset']['code'] }} · {{ $check['asset']['name'] }}</p>
                        <p>{{ $check['captured_at'] }} · {{ match($check['gps_status']){'unavailable'=>__('offline.gps_unavailable'),'mock_reported'=>__('offline.gps_mock'),default=>__('offline.gps_unverified')} }}</p>
                        @if($check['gps'])
                            <p>{{ $check['gps']['latitude'] }}, {{ $check['gps']['longitude'] }} · ±{{ $check['gps']['accuracy_meters'] }} m</p>
                        @endif
                        @if(isset($check['photo']['data']))
                            <img class="max-w-xs w-full rounded-lg" src="data:image/jpeg;base64,{{ $check['photo']['data'] }}" alt="{{ __('offline.photo') }}">
                        @elseif(isset($check['photo']))
                            <p>{{ __('offline.photo_deleted') }}</p>
                        @endif
                    </div>
                @endforeach
                @foreach($report['answers'] as $answer)
                    <div class="rounded-lg border p-3 space-y-2">
                        <p class="font-semibold">{{ $answer['label'] }}</p>
                        @if(isset($answer['photo']['data']))
                            <img class="max-w-xs w-full rounded-lg" src="data:image/jpeg;base64,{{ $answer['photo']['data'] }}" alt="{{ __('offline.photo') }}">
                        @elseif(isset($answer['photo']))
                            <p>{{ __('offline.photo_deleted') }}</p>
                        @else
                            <p>{{ is_array($answer['value']) ? implode(', ', $answer['value']) : ($answer['value'] ?? '—') }}</p>
                            @if($answer['finding'])<p class="text-red-600">{{ __('offline.flag') }}</p>@endif
                        @endif
                    </div>
                @endforeach
                @if($selectedReport->status === 'pending_review' && app(\App\Services\Field\OfflineReports::class)->canReview('write'))
                    <label class="block">{{ __('offline.note') }}
                        <textarea wire:model="note" maxlength="1000" rows="3" class="block w-full rounded-lg border border-gray-300 dark:bg-gray-900"></textarea>
                    </label>
                    @error('note')<p class="text-danger-600">{{ $message }}</p>@enderror
                    <div class="flex flex-wrap gap-2">
                        <x-filament::button wire:click="decide('accepted')" wire:confirm="{{ __('offline.confirm') }}">{{ __('offline.accept') }}</x-filament::button>
                        <x-filament::button color="danger" wire:click="decide('rejected')" wire:confirm="{{ __('offline.confirm') }}">{{ __('offline.reject') }}</x-filament::button>
                    </div>
                @else
                    <p>{{ $selectedReport->status === 'accepted' ? __('offline.accepted') : ($selectedReport->status === 'rejected' ? __('offline.rejected') : __('offline.pending')) }} · {{ $selectedReport->review_note }}</p>
                @endif
            </div>
        @endif
    </div>
</x-filament-panels::page>
