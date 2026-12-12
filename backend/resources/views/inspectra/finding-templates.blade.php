<x-filament-panels::page>
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">{{ __('findings.back_to_registry') }}</x-filament::button>
 <x-filament::section :heading="__('findings.corrective_action_templates')">
 <input wire:model.live.debounce.400ms="search" :placeholder="__('findings.search_code_or_name')" class="w-full rounded border-gray-400 dark:bg-gray-900" />
 @foreach($templates as $t)<div wire:key="template-{{ $t->id }}" class="flex justify-between border-b py-2"><span>{{ $t->code }} — {{ $t->name }} ({{ $t->is_active ? 'Active' : 'Inactive' }})</span><x-filament::button wire:click="editTemplate('{{ $t->id }}')">{{ __('findings.edit') }}</x-filament::button></div>@endforeach
 <x-filament::button wire:click="resetForm">{{ __('findings.new_template') }}</x-filament::button>
 </x-filament::section>
 <x-filament::section :heading="__('findings.template_editor')"><form wire:submit="saveTemplate" class="space-y-3">
 @foreach(['code','name'] as $f)<label class="block">{{ __('findings.' . $f) }}<input wire:model="input.{{ $f }}" required class="block w-full rounded border-gray-400 dark:bg-gray-900" /></label>@error('input.'.$f)<p>{{ $message }}</p>@enderror @error($f)<p>{{ $message }}</p>@enderror @endforeach
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $f)<label class="block">{{ __('findings.' . $f) }}<textarea wire:model="input.{{ $f }}" required maxlength="2000" class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>@error($f)<p>{{ $message }}</p>@enderror @endforeach
 <label><input type="checkbox" wire:model="input.is_active" /> {{ __('findings.active') }}</label>
 <x-filament::button type="submit">{{ __('findings.save_template') }}</x-filament::button></form></x-filament::section>
</x-filament-panels::page>
