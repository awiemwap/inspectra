<x-filament-panels::page>
 <div class="space-y-4">
 <x-filament::section :heading="__('findings.finding_detail')">
 <dl class="space-y-2">
 @foreach([__('findings.finding_id')=>$finding->id,__('findings.asset_code')=>$finding->asset_code,__('findings.asset_name')=>$finding->asset_name,__('findings.area')=>$finding->area_name,__('findings.status')=>$finding->status,__('findings.severity')=>$finding->severity,__('findings.opened_utc')=>$finding->opened_at,__('findings.revision')=>$finding->revision,__('findings.question')=>$detail['label']??null,__('findings.reason')=>$detail['reason']??null,__('findings.actual')=>$detail['actual']??null,__('findings.reference')=>$detail['reference']??null,__('findings.unit')=>$detail['unit']??null,__('findings.recommendation')=>$detail['recommended_action']??$detail['recommendation']??null] as $label=>$value)
 <div><dt class="text-sm font-medium text-gray-500">{{ $label }}</dt><dd class="break-words">{{ is_array($value)||is_bool($value)?json_encode($value,JSON_UNESCAPED_UNICODE):($value??'—') }}</dd></div>
 @endforeach
 </dl>
 </x-filament::section>
 <x-filament::section :heading="__('findings.risk_assessment')">
 @if($canClassify && $finding->status==='open')
 <form wire:submit="classifyRisk" class="space-y-3">
 <label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.likelihood') }} <select wire:model="likelihood" class="block rounded border-gray-400 dark:bg-gray-900">@foreach([1=>__('findings.rare'),2=>__('findings.unlikely'),3=>__('findings.possible'),4=>__('findings.likely'),5=>__('findings.almost_certain')] as $n=>$label)<option value="{{ $n }}">{{ $n }} - {{ $label }}</option>@endforeach</select></label>
 @error('likelihood')<p class="text-danger-600">{{ $message }}</p>@enderror
 <label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.impact') }} <select wire:model="impact" class="block rounded border-gray-400 dark:bg-gray-900">@foreach([1=>__('findings.minor'),2=>__('findings.moderate'),3=>__('findings.serious'),4=>__('findings.major'),5=>__('findings.catastrophic')] as $n=>$label)<option value="{{ $n }}">{{ $n }} - {{ $label }}</option>@endforeach</select></label>
 @error('impact')<p class="text-danger-600">{{ $message }}</p>@enderror
 <label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.assessment_notes') }}<textarea wire:model="riskNotes" maxlength="2000" required class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>
 @error('notes')<p class="text-danger-600">{{ $message }}</p>@enderror
 <p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.score_likelihood_impact_low_1_4_medium_5_11_high_12_19_critical_20_25') }}</p>
 <x-filament::button type="submit" wire:loading.attr="disabled">{{ \App\Support\Ui\TranslationMonitor::translate('findings.save_risk_assessment') }}</x-filament::button>
 </form>
 @endif
 @forelse($riskHistory as $risk)
 <div class="mt-3 border-t pt-3"><p class="font-medium">{{ \App\Support\Ui\TranslationMonitor::translate('findings.revision') }} {{ \App\Support\Ui\LocaleFormat::numeric($risk->revision,0) }} — {{ \App\Support\Ui\FindingLabels::state(ucfirst($risk->severity)) }} ({{ \App\Support\Ui\LocaleFormat::numeric($risk->likelihood,0) }} × {{ \App\Support\Ui\LocaleFormat::numeric($risk->impact,0) }} = {{ \App\Support\Ui\LocaleFormat::numeric($risk->score,0) }})</p><p class="break-words">{{ $risk->notes }}</p><p class="text-sm text-gray-500">User {{ $risk->classified_by }} · {{ $risk->classified_at }} UTC</p></div>
 @empty <p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.no_risk_assessment_yet') }}</p> @endforelse
 </x-filament::section>
 <x-filament::section :heading="__('findings.corrective_action_planning')">
 @php($latestPlan=$planHistory[0]??null)
 @if($canClassify && $finding->status==='open' && count($riskHistory)>0)
<div class="space-y-2"><label class="block">{{ \App\Support\Ui\TranslationMonitor::translate('findings.action_template') }} <select wire:model="templateChoice" class="block w-full rounded border-gray-400 dark:bg-gray-900"><option value="">{{ \App\Support\Ui\TranslationMonitor::translate('findings.select_template') }}</option>@foreach(app(\App\Services\FindingActionTemplates::class)->listing() as $template)<option value="{{ $template->id }}">{{ $template->code }} — {{ $template->name }}</option>@endforeach</select></label><x-filament::button type="button" wire:click="loadTemplate" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('findings.replace_current_plan_fields_with_this_template') }}">{{ \App\Support\Ui\TranslationMonitor::translate('findings.load_template') }}</x-filament::button></div>
 <form wire:submit="savePlan" class="space-y-3">
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)
 <label class="block">{{ __('findings.' . $field) }}<textarea wire:model="planInput.{{ $field }}" required maxlength="2000" class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>
 @error($field)<p class="text-danger-600">{{ $message }}</p>@enderror
 @endforeach
 <x-filament::button type="submit" wire:loading.attr="disabled">{{ \App\Support\Ui\TranslationMonitor::translate('findings.save_new_plan_revision') }}</x-filament::button>
 </form>
 @if($latestPlan && !$latestPlan->approval && (int)$latestPlan->risk_revision===(int)$riskHistory[0]->revision && (int)$latestPlan->created_by!==(int)auth()->id())
 <x-filament::button wire:click="approvePlan" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('findings.approve_this_plan_revision') }}" wire:loading.attr="disabled">{{ \App\Support\Ui\TranslationMonitor::translate('findings.approve_saved_plan') }}</x-filament::button>
 @endif
 @endif
 @forelse($planHistory as $plan)
 <div class="mt-3 border-t pt-3 space-y-2"><p class="font-medium">{{ \App\Support\Ui\TranslationMonitor::translate('work-orders.plan_revision') }} {{ \App\Support\Ui\LocaleFormat::numeric($plan->revision,0) }} · Risk revision {{ \App\Support\Ui\LocaleFormat::numeric($plan->risk_revision,0) }} · {{ $plan->approval?'Approved':'Pending approval' }}</p>
 @if($loop->first && (int)$plan->risk_revision!==(int)($riskHistory[0]->revision??0))<p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.risk_assessment_changed_new_plan_revision_required') }}</p>@endif
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)<div><p class="font-medium">{{ __('findings.' . $field) }}</p><p class="break-words whitespace-pre-wrap">{{ $plan->$field }}</p></div>@endforeach
 <p>User {{ $plan->created_by }} · {{ \App\Support\Ui\LocaleFormat::timestamp($plan->created_at) }} UTC</p>
 @if($plan->approval)<p>Approved by {{ $plan->approval->approved_by }} · {{ \App\Support\Ui\LocaleFormat::timestamp($plan->approval->approved_at) }} UTC</p>@endif
 </div>
 @empty <p>{{ \App\Support\Ui\TranslationMonitor::translate('findings.no_action_plan_yet_classify_risk_before_planning') }}</p> @endforelse
 </x-filament::section>
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('result',['record'=>$finding->task_id])">{{ \App\Support\Ui\TranslationMonitor::translate('findings.source_inspection') }}</x-filament::button>
 <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">{{ \App\Support\Ui\TranslationMonitor::translate('findings.back_to_registry') }}</x-filament::button>
 </div>
</x-filament-panels::page>
