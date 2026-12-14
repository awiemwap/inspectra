<x-filament-panels::page>
<x-filament::section>
@foreach($fields as $field=>$options)
<div class="mb-4" wire:key="preference-{{ $field }}">
<label for="pref-{{ $field }}" class="flex items-center gap-2"><x-filament::icon icon="heroicon-o-adjustments-horizontal" class="h-4 w-4 text-gray-500" aria-hidden="true" />{{ __('inspectra-preferences.'.$field) }}</label>
<select id="pref-{{ $field }}" class="fi-input" wire:model.live="draft.{{ $field }}" @disabled(!in_array($field,$allowed,true))>
<option value="">{{ __('inspectra-preferences.inherit') }}</option>
@foreach($options as $option)<option value="{{ $option }}">{{ $global?($option==='id'?'Bahasa Indonesia':'English'):__(implode('', ['inspectra-ui.', 'theme_']).$option) }}</option>@endforeach
</select>
@if(!in_array($field,$allowed,true))<p>{{ __('inspectra-ui.brand_locked') }}</p>@endif
</div>
@endforeach
@error('preferences')<p role="alert">{{ $message }}</p>@enderror
<div class="flex flex-wrap gap-2"><x-filament::button icon="heroicon-o-check" wire:click="savePreferences" wire:loading.attr="disabled">{{ __('inspectra-ui.theme_apply') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-uturn-left" color="gray" wire:click="discard">{{ __('inspectra-ui.theme_discard') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-path" color="danger" wire:click="resetPreferences" wire:confirm="{{ __('inspectra-ui.brand_confirm_reset') }}">{{ __('inspectra-ui.theme_reset') }}</x-filament::button><span role="status">{{ $dirty?__('inspectra-ui.theme_unsaved'):__('inspectra-ui.theme_unchanged') }}</span></div>
</x-filament::section>
@if(!$global)
<x-filament::section icon="heroicon-o-eye" icon-color="primary" icon-size="md"><x-slot name="heading">{{ __('inspectra-ui.theme_preview') }}</x-slot>
<select aria-label="{{ __('inspectra-ui.theme_device') }}" wire:model.live="device" class="fi-input">@foreach(['desktop','tablet','mobile'] as $d)<option value="{{ $d }}">{{ __(implode('', ['inspectra-ui.', 'theme_']).$d) }}</option>@endforeach</select>
<div class="inspectra-preview inspectra-preview-{{ $preview['theme'] }} inspectra-preview-layout-{{ $preview['layout'] }} inspectra-preview-density-{{ $preview['density'] }} inspectra-preview-mode-{{ $preview['appearance'] }} inspectra-preview-device-{{ in_array($device,['desktop','tablet','mobile'],true)?$device:'desktop' }}" style="--preview-primary:{{ $preview['tokens']['primary'] }}"><header>{{ $brand }}</header><div class="inspectra-preview-body"><nav>{{ __('inspectra-ui.theme_sample_dashboard') }}</nav><main><article>{{ __('inspectra-ui.theme_sample_assets') }} 1250</article></main></div></div>
</x-filament::section>
@endif
@include('inspectra.preference-history')
</x-filament-panels::page>
