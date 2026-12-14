<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        <x-filament::section icon="heroicon-o-shield-check" icon-color="primary">
            <x-slot name="heading">{{ __('field.patrol') }}</x-slot>
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('field.patrol_help') }}</p>
            <label class="flex gap-2 items-center mt-3"><input type="checkbox" wire:model="draft.patrol_enabled"> {{ __('field.enable_patrol') }}</label>
            <div class="grid gap-3 sm:grid-cols-3 mt-4">
                <label>{{ __('field.min_minutes') }}<input class="block w-full rounded border p-2 bg-transparent" type="number" min="1" max="480" wire:model="draft.min_minutes"></label>
                <label>{{ __('field.max_minutes') }}<input class="block w-full rounded border p-2 bg-transparent" type="number" min="1" max="720" wire:model="draft.max_minutes"></label>
                <label>{{ __('field.gap') }}<input class="block w-full rounded border p-2 bg-transparent" type="number" min="10" max="900" wire:model="draft.min_gap_seconds"></label>
            </div>
            <h3 class="font-semibold mt-4">{{ __('field.checkpoints') }}</h3>
            <p class="text-sm">{{ __('field.checkpoint_help') }}</p>
            @foreach($draft['checkpoints'] ?? [] as $i=>$selected)
                <div class="flex items-center gap-2 mt-2" wire:key="field-check-{{ $i }}">
                    <span class="font-semibold">{{ $i+1 }}.</span>
                    <select class="w-full rounded border p-2 bg-transparent" wire:model="draft.checkpoints.{{ $i }}" aria-label="{{ __('field.checkpoints') }}">
                        <option value="">{{ __('field.choose_asset') }}</option>
                        @if($selected && !$assets->contains('id',$selected))<option value="{{ $selected }}">{{ $selected }}</option>@endif
                        @foreach($assets as $asset)<option value="{{ $asset->id }}">{{ $asset->code }} — {{ $asset->name }}</option>@endforeach
                    </select>
                    <x-filament::button type="button" color="danger" icon="heroicon-o-x-mark" wire:click="removeCheckpoint({{ $i }})">{{ __('field.remove') }}</x-filament::button>
                </div>
            @endforeach
            <x-filament::button type="button" class="mt-3" icon="heroicon-o-plus" wire:click="addCheckpoint">{{ __('field.add') }}</x-filament::button>
        </x-filament::section>
        <x-filament::section icon="heroicon-o-camera" icon-color="primary">
            <x-slot name="heading">{{ __('field.photo_policy') }}</x-slot>
            <p class="text-sm">{{ __('field.photo_help') }}</p>
            <label class="flex items-center gap-2 mt-3"><input type="checkbox" wire:model="draft.patrol_photo"> {{ __('field.require_photo') }}</label>
            <label class="block mt-3">{{ __('field.photo_days') }}<input class="block w-full rounded border p-2 bg-transparent" type="number" min="1" max="3650" wire:model="draft.photo_days"></label>
        </x-filament::section>
        <x-filament::section icon="heroicon-o-megaphone" icon-color="primary">
            <x-slot name="heading">{{ __('field.announcement') }}</x-slot>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="draft.announcement_enabled"> {{ __('field.show_announcement') }}</label>
            <textarea class="w-full rounded border p-2 bg-transparent mt-3" wire:model="draft.announcement" maxlength="250" rows="3" aria-label="{{ __('field.announcement') }}"></textarea>
            <p class="text-sm">{{ __('field.announcement_help') }}</p>
        </x-filament::section>
        @if($errors->any())<div role="alert" class="text-danger-600 space-y-1">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <div class="flex flex-wrap gap-2">
            <x-filament::button type="submit" icon="heroicon-o-check" wire:loading.attr="disabled">{{ __('field.save') }}</x-filament::button>
            <x-filament::button type="button" color="gray" icon="heroicon-o-arrow-path" wire:click="reload">{{ __('field.reload') }}</x-filament::button>
        </div>
    </form>
    <x-filament::section icon="heroicon-o-clock" icon-color="primary">
        <x-slot name="heading">{{ __('field.history') }}</x-slot>
        <p class="text-sm">{{ __('field.history_help') }}</p>
        @forelse($patrols as $p)
            <div class="flex flex-wrap items-center justify-between gap-2 py-3 border-b border-gray-200 dark:border-gray-700">
                <div><p class="font-semibold">{{ $p->name }}</p><p class="text-sm">{{ $p->started_at }} UTC · {{ __('field.checked') }} {{ $p->position }}</p></div>
                <div class="flex items-center gap-2"><x-filament::badge>{{ match($p->status==='active' && $p->deadline_at<now('UTC')->format('Y-m-d H:i:s')?'expired':$p->status){'completed'=>__('field.completed'),'expired'=>__('field.expired'),'cancelled'=>__('field.cancelled'),default=>__('field.active')} }}</x-filament::badge>
                <x-filament::button size="sm" color="gray" wire:click="openPatrol('{{ $p->id }}')">{{ __('field.detail') }}</x-filament::button></div>
            </div>
        @empty <p>{{ __('field.no_patrols') }}</p> @endforelse
        @if($selectedPatrol)
            <div class="mt-4 space-y-3">
                <x-filament::button color="gray" wire:click="closePatrol">{{ __('field.close') }}</x-filament::button>
                @forelse($checks as $c)
                    <div class="rounded border p-3"><p class="font-semibold">{{ $c->position+1 }}. {{ $c->code }} — {{ $c->name }}</p>
                        <p>{{ $c->received_at }} UTC · {{ __('field.distance') }} {{ $c->distance_meters }} m · {{ __('field.accuracy') }} {{ $c->accuracy_meters }} m</p>
                        @if($c->photo_data)<img loading="lazy" alt="{{ __('field.photo_policy') }}" class="max-w-full rounded mt-2" style="max-height:260px" src="data:image/jpeg;base64,{{ $c->photo_data }}">
                        @elseif($c->photo_deleted_at)<p>{{ __('field.photo_deleted') }}</p>@endif
                        @if($c->photo_hash)<p class="text-xs break-all">SHA-256: {{ $c->photo_hash }}</p>@endif
                    </div>
                @empty <p>{{ __('field.no_checks') }}</p>@endforelse
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
