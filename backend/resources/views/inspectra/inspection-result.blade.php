<x-filament-panels::page>
 <h2 class="text-xl font-bold">{{ $task->asset->code }} — {{ $task->asset->name }}</h2>
 <p>{{ $e->template_snapshot['title'] }} · Version {{ $e->template_snapshot['version'] }} · {{ $task->status }}</p>
 <p>Inspector: {{ $task->inspector?->name ?? $e->inspector_id }} · Times shown in UTC</p>
 <section class="rounded border p-4"><h3 class="font-bold">Asset compliance history (approved, latest 30)</h3>
 @forelse($trend as $point)
 <div class="my-2"><p>{{ $point['date'] }} — {{ $point['score'] === null ? 'Not scored' : $point['score'].'%' }}</p>@if($point['score'] !== null)<progress max="100" value="{{ $point['score'] }}" style="width:100%"></progress>@endif</div>
 @empty <p>No approved results visible.</p> @endforelse
 </section>
 @foreach($revisions as $r)
 <details class="rounded border p-4" @if($loop->first) open @endif>
 <summary class="font-bold">Revision {{ $r['submission']->revision }} · {{ $r['review']->decision ?? 'Awaiting review' }} · {{ $r['submission']->submitted_at }} UTC</summary>
 <p>Score: {{ $r['summary']['score'] ?? 'Not scored' }} · Pass: {{ $r['summary']['pass'] }} · Fail: {{ $r['summary']['fail'] }} · N/A: {{ $r['summary']['na'] }}</p>
 @if($r['review'])<p>Reviewer ID: {{ $r['review']->reviewer_id }} · {{ $r['review']->reviewed_at }} UTC</p><p>{{ $r['review']->notes }}</p>@endif
 @foreach($e->template_snapshot['questions'] as $q)
 <section class="border-b py-3"><h4 class="font-medium">{{ $q['label'] }}</h4>
 @php($v=$r['answers'][$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 @if(isset($r['images'][$q['id']]))<img alt="Verified evidence" loading="lazy" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $r['images'][$q['id']] }}">@else<p>Historical image unavailable or hash mismatch.</p>@endif
 <p class="break-all">SHA-256: {{ $v['sha256']??'Unavailable' }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v??'Not answered') }}</p>@endif
 </section>
 @endforeach
 <h3 class="font-bold">Findings ({{ count($r['findings']) }})</h3>
 @foreach($r['findings'] as $f)<p>{{ $f['label'] }} — {{ $f['reason'] }} — {{ $f['severity'] }}</p>@endforeach
 </details>
 @endforeach
 @if($audit)
 <section class="rounded border p-4"><h3 class="font-bold">Location audit (latest 100)</h3>@foreach($locations as $l)<p>{{ $l->received_at }} · {{ $l->event_type }} · {{ $l->validation_result }} · {{ $l->rejection_reason }} · Distance {{ $l->distance_meters??'—' }} m · Accuracy {{ $l->accuracy_meters??'—' }} m</p>@endforeach</section>
 <section class="rounded border p-4"><h3 class="font-bold">QR audit (latest 100)</h3>@foreach($qr as $q)<p>{{ $q->received_at }} · {{ $q->event_type }} · {{ $q->policy }} · {{ $q->result }} · {{ $q->reason }}</p>@endforeach</section>
 @endif
 <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">Back to tasks</x-filament::button>
</x-filament-panels::page>
