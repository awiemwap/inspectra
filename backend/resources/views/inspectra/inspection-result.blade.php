<x-filament-panels::page>
 <h2 class="text-xl font-bold">{{ $task->asset->code }} — {{ $task->asset->name }}</h2>
 <p>{{ $e->template_snapshot['title'] }} · {{ __('inspection-execution.version') }} {{ $e->template_snapshot['version'] }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($task->status) }}</p>
 <p>{{ __('inspection-execution.inspector') }} {{ $task->inspector?->name ?? $e->inspector_id }} · {{ __('inspection-execution.times_shown_in_utc') }}</p>
 <section class="rounded border p-4"><h3 class="font-bold">{{ __('inspection-execution.asset_compliance_history_approved_latest_30') }}</h3>
 @forelse($trend as $point)
 <div class="my-2"><p>{{ $point['date'] }} — {{ $point['score'] === null ? __('inspection-execution.not_scored') : $point['score'].'%' }}</p>@if($point['score'] !== null)<progress max="100" value="{{ $point['score'] }}" style="width:100%"></progress>@endif</div>
 @empty <p>{{ __('inspection-execution.no_approved_results_visible') }}</p> @endforelse
 </section>
 @foreach($revisions as $r)
 <details class="rounded border p-4" @if($loop->first) open @endif>
 <summary class="font-bold">{{ __('inspection-execution.revision') }} {{ $r['submission']->revision }} · {{ $r['review'] ? \App\Support\Ui\InspectionExecutionLabels::state($r['review']->decision) : __('inspection-execution.awaiting_review') }} · {{ $r['submission']->submitted_at }} UTC</summary>
 <p>{{ __('inspection-execution.score') }} {{ $r['summary']['score'] ?? __('inspection-execution.not_scored') }} · {{ __('inspection-execution.pass') }}: {{ $r['summary']['pass'] }} · {{ __('inspection-execution.fail') }}: {{ $r['summary']['fail'] }} · N/A: {{ $r['summary']['na'] }}</p>
 @if($r['review'])<p>{{ __('inspection-execution.reviewer_id') }} {{ $r['review']->reviewer_id }} · {{ $r['review']->reviewed_at }} UTC</p><p>{{ $r['review']->notes }}</p>@endif
 @foreach($e->template_snapshot['questions'] as $q)
 <section class="border-b py-3"><h4 class="font-medium">{{ $q['label'] }}</h4>
 @php($v=$r['answers'][$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 @if(isset($r['images'][$q['id']]))<img alt="{{ __('inspection-execution.verified_evidence') }}" loading="lazy" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $r['images'][$q['id']] }}">@else<p>{{ __('inspection-execution.historical_image_unavailable_or_hash_mismatch') }}</p>@endif
 <p class="break-all">SHA-256: {{ $v['sha256']??__('inspection-execution.unavailable') }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v===null ? __('inspection-execution.not_answered') : (in_array($q['type'], ['pass_fail_na','boolean','severity'],true) ? \App\Support\Ui\InspectionExecutionLabels::state($v) : $v)) }}</p>@endif
 </section>
 @endforeach
 <h3 class="font-bold">{{ __('inspection-execution.findings') }} ({{ count($r['findings']) }})</h3>
 @foreach($r['findings'] as $f)<p>{{ $f['label'] }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['reason']) }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['severity']) }}</p>@endforeach
 </details>
 @endforeach
 @if($audit)
 <section class="rounded border p-4"><h3 class="font-bold">{{ __('inspection-execution.location_audit_latest_100') }}</h3>@foreach($locations as $l)<p>{{ $l->received_at }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->event_type) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->validation_result) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->rejection_reason) }} · {{ __('inspection-execution.distance') }} {{ $l->distance_meters??'—' }} m · {{ __('inspection-execution.accuracy') }} {{ $l->accuracy_meters??'—' }} m</p>@endforeach</section>
 <section class="rounded border p-4"><h3 class="font-bold">{{ __('inspection-execution.qr_audit_latest_100') }}</h3>@foreach($qr as $q)<p>{{ $q->received_at }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->event_type) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->policy) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->result) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->reason) }}</p>@endforeach</section>
 @endif
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">{{ __('inspection-execution.back_to_tasks') }}</x-filament::button>
</x-filament-panels::page>
