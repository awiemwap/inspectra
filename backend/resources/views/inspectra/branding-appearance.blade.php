<x-filament-panels::page>
 <x-filament::section icon="heroicon-o-paint-brush" icon-color="primary" icon-size="md">
 <x-slot name="heading">{{ __('inspectra-ui.brand_page') }}</x-slot>
 @foreach(['brand_name'=>__('inspectra-ui.brand_name'),'tagline'=>__('inspectra-ui.brand_tagline'),'primary_color'=>__('inspectra-ui.brand_color'),'theme'=>__('inspectra-ui.theme_gallery'),'layout'=>__('inspectra-ui.theme_layout'),'appearance'=>__('inspectra-ui.theme_appearance'),'density'=>__('inspectra-ui.theme_density'),'hide_powered_by'=>__('inspectra-ui.brand_hide')] as $field=>$label)
 <div class="mb-4" wire:key="branding-{{ $field }}">
 <label><input type="checkbox" wire:model.live="overrides.{{ $field }}" @disabled(!in_array($field,$allowed,true))> {{ $label }} — {{ __('inspectra-ui.brand_override') }}</label>
 @if(!in_array($field,$allowed,true))<p>{{ __('inspectra-ui.brand_locked') }}</p>
 @elseif(($overrides[$field]??false)===true)
 @if($field==='theme')
 <div class="inspectra-theme-gallery">@foreach($presets as $key=>$name)<button type="button" class="inspectra-theme-choice inspectra-preview-{{ $key }}" wire:click="$set('draft.theme','{{ $key }}')" aria-pressed="{{ ($draft['theme']??null)===$key?'true':'false' }}"><span class="inspectra-theme-thumbnail" aria-hidden="true"><i></i><i></i><i></i></span>{{ $name }}</button>@endforeach</div>
 @elseif(isset(\App\Support\Ui\PlatformThemeSettings::FIELDS[$field]))
 <select aria-label="{{ $label }}" class="fi-input" wire:model.live="draft.{{ $field }}">@foreach(\App\Support\Ui\PlatformThemeSettings::FIELDS[$field] as $option)<option value="{{ $option }}">{{ __(implode('', ['inspectra-ui.', 'theme_']).$option) }}</option>@endforeach</select>
 @elseif($field==='hide_powered_by')<input aria-label="{{ $label }}" type="checkbox" wire:model.live="draft.hide_powered_by">
 @elseif($field==='primary_color')<input aria-label="{{ $label }}" type="color" wire:model.live="draft.primary_color"><input aria-label="{{ __('inspectra-ui.brand_color') }} (HEX)" class="fi-input" wire:model.live.debounce.400ms="draft.primary_color"><p>{{ __('inspectra-ui.brand_contrast') }}: {{ number_format($ratio,2) }}:1 ({{ $ratio>=4.5?'PASS':'FAIL' }})</p>
 @else<input aria-label="{{ $label }}" class="fi-input" maxlength="{{ $field==='brand_name'?80:160 }}" wire:model.live.debounce.400ms="draft.{{ $field }}">
 @endif
 @endif
 </div>
 @endforeach
 @error('branding')<p role="alert">{{ $message }}</p>@enderror
 <div class="flex flex-wrap gap-2"><x-filament::button icon="heroicon-o-check" wire:click="saveSettings" wire:loading.attr="disabled">{{ __('inspectra-ui.theme_apply') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-uturn-left" color="gray" wire:click="discard">{{ __('inspectra-ui.theme_discard') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-path" color="danger" wire:click="resetSettings" wire:confirm="{{ __('inspectra-ui.brand_confirm_reset') }}">{{ __('inspectra-ui.theme_reset') }}</x-filament::button><x-filament::button icon="heroicon-o-arrow-path" color="gray" wire:click="refreshBranding" wire:confirm="{{ __('inspectra-ui.brand_refresh_confirm') }}">{{ __('inspectra-ui.brand_refresh') }}</x-filament::button><span role="status">{{ $dirty?__('inspectra-ui.theme_unsaved'):__('inspectra-ui.theme_unchanged') }}</span></div>
 </x-filament::section>
 <x-filament::section icon="heroicon-o-cube" icon-color="primary" icon-size="md"><x-slot name="heading">{{ __('inspectra-ui.brand_assets') }}</x-slot>
 @foreach($assets as $kind=>$asset)<div class="mb-4" wire:key="asset-{{ $kind }}"><strong>{{ $kind==='logo'?__('inspectra-ui.brand_logo'):__('inspectra-ui.brand_favicon') }}</strong><img src="{{ $asset['url'] }}" alt="{{ $kind }}" style="max-width:180px;max-height:80px;object-fit:contain"><p>{{ $kind==='logo'?'2 MB':'512 KB' }} · PNG / JPEG / WebP</p>
 @if($asset['allowed'])<input type="file" accept="image/png,image/jpeg,image/webp" wire:model="{{ $kind }}Upload" aria-label="{{ $kind }}"><x-filament::button icon="heroicon-o-arrow-up-tray" wire:click="uploadAsset('{{ $kind }}')" wire:loading.attr="disabled">{{ __('inspectra-ui.brand_upload') }}</x-filament::button>@else<p>{{ __('inspectra-ui.brand_locked') }}</p>@endif
 @if($asset['snapshot']['metadata'])<x-filament::button icon="heroicon-o-trash" color="danger" wire:click="removeAsset('{{ $kind }}')" wire:confirm="{{ __('inspectra-ui.brand_confirm_remove') }}">{{ __('inspectra-ui.brand_remove') }}</x-filament::button>@endif
 @error($kind.'Upload')<p role="alert">{{ $message }}</p>@enderror
 </div>@endforeach @error('asset')<p role="alert">{{ $message }}</p>@enderror
 </x-filament::section>
 <x-filament::section icon="heroicon-o-eye" icon-color="primary" icon-size="md"><x-slot name="heading">{{ __('inspectra-ui.theme_preview') }}</x-slot>
 <select aria-label="{{ __('inspectra-ui.theme_device') }}" wire:model.live="device" class="fi-input">@foreach(['desktop','tablet','mobile'] as $d)<option value="{{ $d }}">{{ __(implode('', ['inspectra-ui.', 'theme_']).$d) }}</option>@endforeach</select>
 <div class="inspectra-preview inspectra-preview-{{ $preview['theme'] }} inspectra-preview-layout-{{ $preview['layout'] }} inspectra-preview-density-{{ $preview['density'] }} inspectra-preview-mode-{{ $preview['appearance'] }} inspectra-preview-device-{{ in_array($device,['desktop','tablet','mobile'],true)?$device:'desktop' }}" style="--preview-primary:{{ $primary }}">
 <header><img src="{{ $assets['favicon']['url'] }}" alt="" style="width:16px;display:inline-block"><img src="{{ $assets['logo']['url'] }}" alt="" style="max-width:100px;max-height:32px;display:inline-block"> {{ $brand }}</header><div class="inspectra-preview-body"><nav>{{ __('inspectra-ui.theme_sample_dashboard') }} · {{ __('inspectra-ui.theme_sample_assets') }}</nav><main><h3>{{ $tagline }}</h3><article>{{ __('inspectra-ui.theme_sample_assets') }} 1250</article><article>{{ __('inspectra-ui.compliance') }} 98%</article></main></div>@unless($hide)<footer>{{ __('inspectra-ui.brand_powered_by') }}</footer>@endunless</div>
 </x-filament::section>
 <x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md"><x-slot name="heading">{{ __('inspectra-ui.theme_history') }}</x-slot>
 @foreach($events as $event)<p>{{ $event->revision }} · {{ $event->actor_id }} · {{ $event->created_at }} UTC · {{ $event->previous_settings }} → {{ $event->new_settings }}</p>@endforeach
 @foreach($assets as $kind=>$asset)@foreach($asset['history'] as $event)<p>{{ $kind }} · {{ $event->event }} · {{ $event->revision }} · {{ $event->actor_id }} · {{ $event->created_at }} UTC</p>@endforeach @endforeach
 </x-filament::section>
</x-filament-panels::page>
