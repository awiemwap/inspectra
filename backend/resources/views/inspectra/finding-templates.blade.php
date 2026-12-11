<x-filament-panels::page>
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">Back to registry</x-filament::button>
 <x-filament::section heading="Corrective action templates">
 <input wire:model.live.debounce.400ms="search" placeholder="Search code or name" class="w-full rounded border-gray-400 dark:bg-gray-900" />
 @foreach($templates as $t)<div wire:key="template-{{ $t->id }}" class="flex justify-between border-b py-2"><span>{{ $t->code }} — {{ $t->name }} ({{ $t->is_active ? 'Active' : 'Inactive' }})</span><x-filament::button wire:click="editTemplate('{{ $t->id }}')">Edit</x-filament::button></div>@endforeach
 <x-filament::button wire:click="resetForm">New template</x-filament::button>
 </x-filament::section>
 <x-filament::section heading="Template editor"><form wire:submit="saveTemplate" class="space-y-3">
 @foreach(['code','name'] as $f)<label class="block">{{ ucfirst($f) }}<input wire:model="input.{{ $f }}" required class="block w-full rounded border-gray-400 dark:bg-gray-900" /></label>@error('input.'.$f)<p>{{ $message }}</p>@enderror @error($f)<p>{{ $message }}</p>@enderror @endforeach
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $f)<label class="block">{{ ucfirst(str_replace('_',' ',$f)) }}<textarea wire:model="input.{{ $f }}" required maxlength="2000" class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>@error($f)<p>{{ $message }}</p>@enderror @endforeach
 <label><input type="checkbox" wire:model="input.is_active" /> Active</label>
 <x-filament::button type="submit">Save template</x-filament::button></form></x-filament::section>
</x-filament-panels::page>
