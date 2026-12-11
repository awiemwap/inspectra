<x-filament-panels::page>
 <div class="space-y-4">
 <x-filament::section heading="Finding detail">
 <dl class="space-y-2">
 @foreach(['Finding ID'=>$finding->id,'Asset code'=>$finding->asset_code,'Asset name'=>$finding->asset_name,'Area'=>$finding->area_name,'Status'=>$finding->status,'Severity'=>$finding->severity,'Opened (UTC)'=>$finding->opened_at,'Revision'=>$finding->revision,'Question'=>$detail['label']??null,'Reason'=>$detail['reason']??null,'Actual'=>$detail['actual']??null,'Reference'=>$detail['reference']??null,'Unit'=>$detail['unit']??null,'Recommendation'=>$detail['recommended_action']??$detail['recommendation']??null] as $label=>$value)
 <div><dt class="text-sm font-medium text-gray-500">{{ $label }}</dt><dd class="break-words">{{ is_array($value)||is_bool($value)?json_encode($value,JSON_UNESCAPED_UNICODE):($value??'—') }}</dd></div>
 @endforeach
 </dl>
 </x-filament::section>
 <x-filament::section heading="Risk assessment">
 @if($canClassify && $finding->status==='open')
 <form wire:submit="classifyRisk" class="space-y-3">
 <label class="block">Likelihood <select wire:model="likelihood" class="block rounded border-gray-400 dark:bg-gray-900">@foreach([1=>'Rare',2=>'Unlikely',3=>'Possible',4=>'Likely',5=>'Almost certain'] as $n=>$label)<option value="{{ $n }}">{{ $n }} - {{ $label }}</option>@endforeach</select></label>
 @error('likelihood')<p class="text-danger-600">{{ $message }}</p>@enderror
 <label class="block">Impact <select wire:model="impact" class="block rounded border-gray-400 dark:bg-gray-900">@foreach([1=>'Minor',2=>'Moderate',3=>'Serious',4=>'Major',5=>'Catastrophic'] as $n=>$label)<option value="{{ $n }}">{{ $n }} - {{ $label }}</option>@endforeach</select></label>
 @error('impact')<p class="text-danger-600">{{ $message }}</p>@enderror
 <label class="block">Assessment notes<textarea wire:model="riskNotes" maxlength="2000" required class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>
 @error('notes')<p class="text-danger-600">{{ $message }}</p>@enderror
 <p>Score = likelihood × impact. Low 1–4; Medium 5–11; High 12–19; Critical 20–25.</p>
 <x-filament::button type="submit" wire:loading.attr="disabled">Save risk assessment</x-filament::button>
 </form>
 @endif
 @forelse($riskHistory as $risk)
 <div class="mt-3 border-t pt-3"><p class="font-medium">Revision {{ $risk->revision }} — {{ ucfirst($risk->severity) }} ({{ $risk->likelihood }} × {{ $risk->impact }} = {{ $risk->score }})</p><p class="break-words">{{ $risk->notes }}</p><p class="text-sm text-gray-500">User {{ $risk->classified_by }} · {{ $risk->classified_at }} UTC</p></div>
 @empty <p>No risk assessment yet.</p> @endforelse
 </x-filament::section>
 <x-filament::section heading="Corrective action planning">
 @php($latestPlan=$planHistory[0]??null)
 @if($canClassify && $finding->status==='open' && count($riskHistory)>0)
<div class="space-y-2"><label class="block">Action template <select wire:model="templateChoice" class="block w-full rounded border-gray-400 dark:bg-gray-900"><option value="">Select template</option>@foreach(app(\App\Services\FindingActionTemplates::class)->listing() as $template)<option value="{{ $template->id }}">{{ $template->code }} — {{ $template->name }}</option>@endforeach</select></label><x-filament::button type="button" wire:click="loadTemplate" wire:confirm="Replace current plan fields with this template?">Load template</x-filament::button></div>
 <form wire:submit="savePlan" class="space-y-3">
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)
 <label class="block">{{ ucfirst(str_replace('_',' ',$field)) }}<textarea wire:model="planInput.{{ $field }}" required maxlength="2000" class="block w-full rounded border-gray-400 dark:bg-gray-900"></textarea></label>
 @error($field)<p class="text-danger-600">{{ $message }}</p>@enderror
 @endforeach
 <x-filament::button type="submit" wire:loading.attr="disabled">Save new plan revision</x-filament::button>
 </form>
 @if($latestPlan && !$latestPlan->approval && (int)$latestPlan->risk_revision===(int)$riskHistory[0]->revision && (int)$latestPlan->created_by!==(int)auth()->id())
 <x-filament::button wire:click="approvePlan" wire:confirm="Approve this plan revision?" wire:loading.attr="disabled">Approve saved plan</x-filament::button>
 @endif
 @endif
 @forelse($planHistory as $plan)
 <div class="mt-3 border-t pt-3 space-y-2"><p class="font-medium">Plan revision {{ $plan->revision }} · Risk revision {{ $plan->risk_revision }} · {{ $plan->approval?'Approved':'Pending approval' }}</p>
 @if($loop->first && (int)$plan->risk_revision!==(int)($riskHistory[0]->revision??0))<p>Risk assessment changed. New plan revision required.</p>@endif
 @foreach(\App\Services\FindingActionPlanning::FIELDS as $field)<div><p class="font-medium">{{ ucfirst(str_replace('_',' ',$field)) }}</p><p class="break-words whitespace-pre-wrap">{{ $plan->$field }}</p></div>@endforeach
 <p>User {{ $plan->created_by }} · {{ $plan->created_at }} UTC</p>
 @if($plan->approval)<p>Approved by {{ $plan->approval->approved_by }} · {{ $plan->approval->approved_at }} UTC</p>@endif
 </div>
 @empty <p>No action plan yet. Classify risk before planning.</p> @endforelse
 </x-filament::section>
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('result',['record'=>$finding->task_id])">Source inspection</x-filament::button>
 <x-filament::button tag="a" color="gray" :href="\App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index')">Back to registry</x-filament::button>
 </div>
</x-filament-panels::page>
