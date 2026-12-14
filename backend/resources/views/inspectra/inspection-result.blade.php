<x-filament-panels::page>
 <h2 class="text-xl font-bold">{{ $task->asset->code }} — {{ $task->asset->name }}</h2>
 <p>{{ $e->template_snapshot['title'] }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.version') }} {{ $e->template_snapshot['version'] }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($task->status) }}</p>
 <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.inspector') }} {{ $task->inspector?->name ?? $e->inspector_id }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.times_shown_in_utc') }}</p>
 <section class="rounded border p-4"><h3 class="font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.asset_compliance_history_approved_latest_30') }}</h3>
 @forelse($trend as $point)
 <div class="my-2"><p>{{ \App\Support\Ui\LocaleFormat::timestamp($point['date']) }} — {{ $point['score'] === null ? __('inspection-execution.not_scored') : \App\Support\Ui\LocaleFormat::percent($point['score']) }}</p>@if($point['score'] !== null)<progress max="100" value="{{ $point['score'] }}" style="width:100%"></progress>@endif</div>
 @empty <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.no_approved_results_visible') }}</p> @endforelse
 </section>
 @foreach($revisions as $r)
 <details class="rounded border p-4" @if($loop->first) open @endif>
 <summary class="font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.revision') }} {{ \App\Support\Ui\LocaleFormat::numeric($r['submission']->revision,0) }} · {{ $r['review'] ? \App\Support\Ui\InspectionExecutionLabels::state($r['review']->decision) : __('inspection-execution.awaiting_review') }} · {{ \App\Support\Ui\LocaleFormat::timestamp($r['submission']->submitted_at) }} UTC</summary>
 <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.score') }} {{ ($r['summary']['score'] ?? null) === null ? __('inspection-execution.not_scored') : \App\Support\Ui\LocaleFormat::percent($r['summary']['score']) }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.pass') }}: {{ \App\Support\Ui\LocaleFormat::numeric($r['summary']['pass'],0) }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.fail') }}: {{ \App\Support\Ui\LocaleFormat::numeric($r['summary']['fail'],0) }} · N/A: {{ \App\Support\Ui\LocaleFormat::numeric($r['summary']['na'],0) }}</p>
 @if($r['review'])<p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.reviewer_id') }} {{ $r['review']->reviewer_id }} · {{ \App\Support\Ui\LocaleFormat::timestamp($r['review']->reviewed_at) }} UTC</p><p>{{ $r['review']->notes }}</p>@endif
 @foreach($e->template_snapshot['questions'] as $q)
 <section class="border-b py-3"><h4 class="font-medium">{{ $q['label'] }}</h4>
 @php($v=$r['answers'][$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 @if(isset($r['images'][$q['id']]))<img alt="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.verified_evidence') }}" loading="lazy" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $r['images'][$q['id']] }}">@elseif(isset($r['removed'][$q['id']]))<p>{{ __('field.photo_deleted') }}</p>@else<p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.historical_image_unavailable_or_hash_mismatch') }}</p>@endif
 <p class="break-all">SHA-256: {{ $v['sha256']??__('inspection-execution.unavailable') }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v===null ? __('inspection-execution.not_answered') : (in_array($q['type'], ['pass_fail_na','boolean','severity'],true) ? \App\Support\Ui\InspectionExecutionLabels::state($v) : $v)) }}</p>@endif
 </section>
 @endforeach
 <h3 class="font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.findings') }} ({{ count($r['findings']) }})</h3>
 @foreach($r['findings'] as $f)<p>{{ $f['label'] }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['reason']) }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['severity']) }}</p>@endforeach
 </details>
 @endforeach
 @if($audit)
 <section class="rounded border p-4"><h3 class="font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.location_audit_latest_100') }}</h3>@foreach($locations as $l)<p>{{ \App\Support\Ui\LocaleFormat::timestamp($l->received_at) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->event_type) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->validation_result) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($l->rejection_reason) }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.distance') }} {{ \App\Support\Ui\LocaleFormat::numeric($l->distance_meters,1) }} m · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.accuracy') }} {{ \App\Support\Ui\LocaleFormat::numeric($l->accuracy_meters,1) }} m</p>@endforeach</section>
 <section class="rounded border p-4"><h3 class="font-bold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.qr_audit_latest_100') }}</h3>@foreach($qr as $q)<p>{{ \App\Support\Ui\LocaleFormat::timestamp($q->received_at) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->event_type) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->policy) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->result) }} · {{ \App\Support\Ui\InspectionExecutionLabels::state($q->reason) }}</p>@endforeach</section>
 @endif
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.back_to_tasks') }}</x-filament::button>
</x-filament-panels::page>
