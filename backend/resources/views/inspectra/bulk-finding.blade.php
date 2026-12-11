<x-filament-panels::page>
    <div class="space-y-4">
        <h2 class="text-xl font-bold">Bulk finding planning — {{ count($rows) }} selected</h2>
        <p>Review each finding. Shared inputs must be appropriate for every selected item. All changes are rolled back if any item fails.</p>
        <div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr>@foreach(['Asset','Area','Question','Reason','Severity','Risk rev.','Plan rev.'] as $heading)<th class="p-2 text-left">{{ $heading }}</th>@endforeach</tr></thead><tbody>
        @foreach($rows as $row)<tr class="border-b">@foreach(['asset','area','question','reason','severity','risk','plan'] as $key)<td class="p-2">{{ $row[$key] }}</td>@endforeach</tr>@endforeach
        </tbody></table></div>
        <form wire:submit="applyBatch" class="space-y-4">
            <label class="block">Operation <select wire:model.live="mode" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"><option value="risk">Risk assessment</option><option value="plan">Action planning</option></select></label>
            @if($mode==='risk')
                @foreach(['likelihood'=>'Likelihood','impact'=>'Impact'] as $key=>$label)
                    <label class="block">{{ $label }} <select wire:model="{{ $key }}" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900">@for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></label>
                @endforeach
                <label class="block">Assessment notes <textarea wire:model="notes" maxlength="2000" required class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"></textarea></label>
            @else
<div class="space-y-2"><label class="block">Action template <select wire:model="templateChoice" class="block w-full rounded border-gray-400 dark:bg-gray-900"><option value="">Select template</option>@foreach(app(\App\Services\FindingActionTemplates::class)->listing() as $template)<option value="{{ $template->id }}">{{ $template->code }} — {{ $template->name }}</option>@endforeach</select></label><x-filament::button type="button" wire:click="loadTemplate" wire:confirm="Replace current plan fields with this template?">Load template</x-filament::button></div>
                @if(collect($rows)->contains(fn($r)=>$r['risk']===0))<p class="text-danger-600">Some findings have no risk assessment. Assess them first.</p>@endif
                @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)
                    <label class="block">{{ ucfirst(str_replace('_',' ',$field)) }} <textarea wire:model="plan.{{ $field }}" required maxlength="2000" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"></textarea></label>
                @endforeach
            @endif
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="confirmed" required> I reviewed every selected finding and confirm the shared inputs are appropriate.</label>
            <x-filament::button type="submit" wire:loading.attr="disabled">Apply batch</x-filament::button>
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">Back to registry</x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
