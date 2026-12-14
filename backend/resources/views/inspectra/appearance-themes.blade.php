<x-filament-panels::page>
 <x-filament::section icon="heroicon-o-swatch" icon-color="primary" icon-size="md">
  <x-slot name="heading">{{ __('inspectra-ui.theme_gallery') }}</x-slot>
  <div class="inspectra-theme-gallery">
   @foreach($presets as $key=>$label)
    <button type="button" wire:click="$set('draft.theme', '{{ $key }}')" aria-pressed="{{ ($draft['theme']??null)===$key?'true':'false' }}" class="inspectra-theme-choice inspectra-preview-{{ $key }}">
     <span class="inspectra-theme-thumbnail" aria-hidden="true"><i></i><i></i><i></i></span>
     <strong>{{ $label }}</strong>
     @if(($saved['theme']??null)===$key)<span>{{ __('inspectra-ui.theme_active') }}</span>@endif
    </button>
   @endforeach
  </div>
  <div class="inspectra-theme-gallery">
   @foreach(['layout'=>\App\Support\Ui\ThemeRegistry::LAYOUTS,'appearance'=>\App\Support\Ui\ThemeRegistry::APPEARANCES,'density'=>\App\Support\Ui\ThemeRegistry::DENSITIES] as $field=>$options)
    <label>{{ __(implode('', ['inspectra-ui.', 'theme_']).$field) }}<select wire:model.live="draft.{{ $field }}" class="fi-input">
     @foreach($options as $option)<option value="{{ $option }}">{{ __(implode('', ['inspectra-ui.', 'theme_']).$option) }}</option>@endforeach
    </select></label>
   @endforeach
  </div>
  @error('draft')<p role="alert">{{ $message }}</p>@enderror
  <div class="flex flex-wrap gap-2 mt-4">
   <x-filament::button wire:click="applyTheme" wire:loading.attr="disabled">{{ __('inspectra-ui.theme_apply') }}</x-filament::button>
   <x-filament::button icon="heroicon-o-arrow-path" color="gray" wire:click="resetDraft">{{ __('inspectra-ui.theme_reset') }}</x-filament::button>
   <x-filament::button icon="heroicon-o-arrow-uturn-left" color="gray" wire:click="discard">{{ __('inspectra-ui.theme_discard') }}</x-filament::button>
   <span role="status">{{ $draft===$saved?__('inspectra-ui.theme_unchanged'):__('inspectra-ui.theme_unsaved') }}</span>
  </div>
 </x-filament::section>
 <x-filament::section icon="heroicon-o-eye" icon-color="primary" icon-size="md">
  <x-slot name="heading">{{ __('inspectra-ui.theme_preview') }}</x-slot>
  <label>{{ __('inspectra-ui.theme_device') }}<select wire:model.live="device" class="fi-input">
   @foreach(['desktop','tablet','mobile'] as $d)<option value="{{ $d }}">{{ __(implode('', ['inspectra-ui.', 'theme_']).$d) }}</option>@endforeach
  </select></label>
  <div class="inspectra-preview inspectra-preview-{{ $preview['theme'] }} inspectra-preview-layout-{{ $preview['layout'] }} inspectra-preview-density-{{ $preview['density'] }} inspectra-preview-mode-{{ $preview['appearance'] }} inspectra-preview-device-{{ in_array($device,['desktop','tablet','mobile'],true)?$device:'desktop' }}">
   <header>INSPECTRA</header><div class="inspectra-preview-body"><nav>{{ __('inspectra-ui.theme_sample_dashboard') }} · {{ __('inspectra-ui.theme_sample_assets') }}</nav><main><h3>{{ __('inspectra-ui.theme_sample_dashboard') }}</h3><div class="inspectra-theme-gallery"><article>{{ __('inspectra-ui.theme_sample_assets') }}<strong>1250</strong></article><article>{{ __('inspectra-ui.compliance') }}<strong>98%</strong></article></div><article>{{ __('inspectra-ui.theme_sample_data') }}</article></main></div>
  </div>
 </x-filament::section>
 <x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md">
  <x-slot name="heading">{{ __('inspectra-ui.theme_history') }}</x-slot>
  @foreach($events as $event)<p>{{ $event->revision }} · {{ __('inspectra-ui.theme_actor') }} {{ $event->actor_id }} · {{ $event->created_at }} UTC · {{ json_encode(json_decode($event->new_settings,true)) }}</p>@endforeach
 </x-filament::section>
</x-filament-panels::page>
