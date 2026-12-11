<x-filament-panels::page>
<div class="space-y-4">
<h2 class="text-xl font-bold">Bulk approval and suggested groups</h2>
<p>Groups are suggestions only. Review every plan and its risk revision before approval.</p>
<label>Group by <select wire:model.live="groupBy" class="rounded border-gray-400 dark:bg-gray-900"><option value="reason">Finding reason</option><option value="area">Area name</option><option value="severity">Severity</option></select></label>
@foreach($groups as $key=>$ids)<div class="border rounded p-3">{{ $key }} — {{ count($ids) }} findings <x-filament::button type="button" wire:click='chooseGroup(@json((string)$key))'>Select eligible group members</x-filament::button></div>@endforeach
<form wire:submit="approveBatch" class="space-y-4">
@foreach($rows as $row)<div class="border rounded p-3" wire:key="approval-{{ $row['id'] }}">
<label><input type="checkbox" wire:model.live="selected" value="{{ $row['id'] }}" @disabled($row['eligibility']!=='Eligible')> {{ $row['asset'] }} — {{ $row['question'] }}</label>
<p>{{ $row['area'] }} · {{ $row['reason'] }} · {{ $row['severity'] }} · Risk {{ $row['risk'] }} · Plan {{ $row['plan'] }}</p><p>{{ $row['eligibility'] }}</p>
@foreach($row['content'] as $field=>$value)<p><strong>{{ ucfirst(str_replace('_',' ',$field)) }}:</strong> {{ $value }}</p>@endforeach
</div>@endforeach
<label><input type="checkbox" wire:model="confirmed" required> I reviewed every selected plan and confirm approval.</label>
<x-filament::button type="submit" wire:loading.attr="disabled">Approve selected ({{ count($selected) }})</x-filament::button>
<x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">Back to registry</x-filament::button>
</form></div></x-filament-panels::page>
