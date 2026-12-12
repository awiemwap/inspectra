<x-filament-panels::page>
<div class="space-y-4">
<h2 class="text-xl font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('findings.bulk_approval_and_suggested_groups') }}</h2>
<p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.groups_are_suggestions_only_review_every_plan_and_its_risk_revision_before_approval') }}</p>
<label>{{ \App\Support\Ui\TranslationMonitor::translate('findings.group_by') }} <select wire:model.live="groupBy" class="rounded border-gray-400 dark:bg-gray-900"><option value="reason">{{ \App\Support\Ui\TranslationMonitor::translate('findings.finding_reason') }}</option><option value="area">{{ \App\Support\Ui\TranslationMonitor::translate('findings.area_name') }}</option><option value="severity">{{ \App\Support\Ui\TranslationMonitor::translate('findings.severity') }}</option></select></label>
@foreach($groups as $key=>$ids)<div class="border rounded p-3">{{ $key }} — {{ count($ids) }} findings <x-filament::button type="button" wire:click='chooseGroup(@json((string)$key))'>{{ \App\Support\Ui\TranslationMonitor::translate('findings.select_eligible_group_members') }}</x-filament::button></div>@endforeach
<form wire:submit="approveBatch" class="space-y-4">
@foreach($rows as $row)<div class="border rounded p-3" wire:key="approval-{{ $row['id'] }}">
<label><input type="checkbox" wire:model.live="selected" value="{{ $row['id'] }}" @disabled($row['eligibility']!=='Eligible')> {{ $row['asset'] }} — {{ $row['question'] }}</label>
<p>{{ $row['area'] }} · {{ $row['reason'] }} · {{ \App\Support\Ui\FindingLabels::state($row['severity']) }} · Risk {{ $row['risk'] }} · Plan {{ $row['plan'] }}</p><p>{{ \App\Support\Ui\FindingLabels::state($row['eligibility']) }}</p>
@foreach($row['content'] as $field=>$value)<p><strong>{{ __('findings.' . $field) }}:</strong> {{ $value }}</p>@endforeach
</div>@endforeach
<label><input type="checkbox" wire:model="confirmed" required> {{ \App\Support\Ui\TranslationMonitor::translate('findings.i_reviewed_every_selected_plan_and_confirm_approval') }}</label>
<x-filament::button type="submit" wire:loading.attr="disabled">Approve selected ({{ count($selected) }})</x-filament::button>
<x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">{{ \App\Support\Ui\TranslationMonitor::translate('findings.back_to_registry') }}</x-filament::button>
</form></div></x-filament-panels::page>
