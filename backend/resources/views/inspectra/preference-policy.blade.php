<x-filament-panels::page><x-filament::section>
@foreach($allowed as $field)<label class="block"><input type="checkbox" value="{{ $field }}" wire:model.live="draft.allowed"> {{ __('inspectra-preferences.'.$field) }}</label>@endforeach
@error('preferences')<p role="alert">{{ $message }}</p>@enderror
<div class="flex flex-wrap gap-2"><x-filament::button icon="heroicon-o-check" wire:click="savePreferences">{{ __('inspectra-ui.theme_apply') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-uturn-left" color="gray" wire:click="discard">{{ __('inspectra-ui.theme_discard') }}</x-filament::button></div>
</x-filament::section>@include('inspectra.preference-history')</x-filament-panels::page>
