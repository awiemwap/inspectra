<x-filament-panels::page>
    <div class="space-y-4">
        <h2 class="text-xl font-bold">Bulk finding planning — {{ count($rows) }} selected</h2>
        <p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.review_each_finding_shared_inputs_must_be_appropriate_for_every_selected_item_all_changes_are_rolled_back_if_any_item_fails') }}</p>
        <div class="overflow-x-auto"><table class="inspectra-data-table w-full text-sm"><thead><tr>@foreach([__('findings.asset'),__('findings.area'),__('findings.question'),__('findings.reason'),__('findings.severity'),__('findings.risk_rev'),__('findings.plan_rev')] as $heading)<th class="p-2 text-left">{{ $heading }}</th>@endforeach</tr></thead><tbody>
        @foreach($rows as $row)<tr class="border-b">@foreach(['asset','area','question','reason','severity','risk','plan'] as $key)<td class="p-2">{{ $row[$key] }}</td>@endforeach</tr>@endforeach
        </tbody></table></div>
        <form wire:submit="applyBatch" class="space-y-4">
            <label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.operation') }} <select wire:model.live="mode" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"><option value="risk">{{ \App\Support\Ui\TranslationMonitor::translate('findings.risk_assessment') }}</option><option value="plan">{{ \App\Support\Ui\TranslationMonitor::translate('findings.action_planning') }}</option></select></label>
            @if($mode==='risk')
                @foreach(['likelihood'=>__('findings.likelihood'),'impact'=>__('findings.impact')] as $key=>$label)
                    <label class="block">{{ $label }} <select wire:model="{{ $key }}" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900">@for($i=1;$i<=5;$i++)<option value="{{ $i }}">{{ $i }}</option>@endfor</select></label>
                @endforeach
                <label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.assessment_notes') }} <textarea wire:model="notes" maxlength="2000" required class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"></textarea></label>
            @else
<div class="space-y-2"><label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.action_template') }} <select wire:model="templateChoice" class="block w-full rounded border-gray-400 dark:bg-gray-900"><option value="">{{ \App\Support\Ui\TranslationMonitor::translate('findings.select_template') }}</option>@foreach(app(\App\Services\FindingActionTemplates::class)->listing() as $template)<option value="{{ $template->id }}">{{ $template->code }} — {{ $template->name }}</option>@endforeach</select></label><x-filament::button type="button" wire:click="loadTemplate" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('findings.replace_current_plan_fields_with_this_template') }}">{{ \App\Support\Ui\TranslationMonitor::translate('findings.load_template') }}</x-filament::button></div>
                @if(collect($rows)->contains(fn($r)=>$r['risk']===0))<p class="text-danger-600">{{ \App\Support\Ui\TranslationMonitor::translate('findings.some_findings_have_no_risk_assessment_assess_them_first') }}</p>@endif
                @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)
                    <label class="block">{{ __('findings.' . $field) }} <textarea wire:model="plan.{{ $field }}" required maxlength="2000" class="block w-full rounded-lg border-gray-400 dark:bg-gray-900"></textarea></label>
                @endforeach
            @endif
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="confirmed" required> {{ \App\Support\Ui\TranslationMonitor::translate('findings.i_reviewed_every_selected_finding_and_confirm_the_shared_inputs_are_appropriate') }}</label>
            <x-filament::button type="submit" wire:loading.attr="disabled">{{ \App\Support\Ui\TranslationMonitor::translate('findings.apply_batch') }}</x-filament::button>
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">{{ \App\Support\Ui\TranslationMonitor::translate('findings.back_to_registry') }}</x-filament::button>
        </form>
    </div>
</x-filament-panels::page>
