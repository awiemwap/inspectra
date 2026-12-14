<x-filament-panels::page>
 <div class="space-y-4">
  <h2 class="text-xl font-bold">{{ $snapshot['title'] }}</h2>
  <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.version') }} {{ $snapshot['version'] }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.draft_mode_save_before_leaving') }}</p>
  <p class="whitespace-pre-wrap">{{ $snapshot['instructions'] ?? '' }}</p>
  @foreach($snapshot['questions'] as $q)
   @php($c = $q['config'] ?? [])
   @php($id = 'question-'.$q['id'])
   <fieldset class="rounded-xl border p-4 space-y-2" wire:key="{{ $id }}">
    <legend class="font-semibold">{{ $q['position'] }}. {{ $q['label'] }} {{ $q['is_required'] ? '*' : '' }}</legend>
    @switch($q['type'])
     @case('pass_fail_na') @case('boolean') @case('severity')
      @php($options = match($q['type']) {'boolean'=>['yes'=>__('inspection-execution.yes'),'no'=>__('inspection-execution.no')],'severity'=>['low'=>__('inspection-execution.low'),'medium'=>__('inspection-execution.medium'),'high'=>__('inspection-execution.high'),'critical'=>__('inspection-execution.critical')],default=>($c['allow_na']??true)?['pass'=>__('inspection-execution.pass'),'fail'=>__('inspection-execution.fail'),'na'=>__('inspection-execution.n_a')]:['pass'=>__('inspection-execution.pass'),'fail'=>__('inspection-execution.fail')]})
      @foreach($options as $value=>$label)
       <label class="block"><input type="radio" wire:model="answers.{{ $q['id'] }}" name="{{ $id }}" value="{{ $value }}"> {{ $label }}</label>
      @endforeach
      @break
     @case('number')
      <input wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" type="number" step="any" class="rounded border p-2 bg-transparent"> {{ $c['unit'] ?? '' }}
      @if(isset($c['min']) || isset($c['max']))<p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.reference_range') }} {{ $c['min'] ?? '—' }} {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.to') }} {{ $c['max'] ?? '—' }}</p>@endif
      @break
     @case('text')
      <input wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" type="text" maxlength="{{ $c['max_length'] ?? 255 }}" class="w-full rounded border p-2 bg-transparent">
      @break
     @case('textarea')
      <textarea wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" maxlength="{{ $c['max_length'] ?? 5000 }}" class="w-full rounded border p-2 bg-transparent"></textarea>
      @break
     @case('date')
      <input wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" type="date" class="rounded border p-2 bg-transparent">
      @break
     @case('single_select')
      <select wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" class="w-full rounded border p-2 bg-transparent"><option value="">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.choose_an_option') }}</option>@foreach(explode("\n",$c['options']??'') as $option)<option>{{ $option }}</option>@endforeach</select>
      @break
     @case('multiple_select')
      @foreach(explode("\n",$c['options']??'') as $option)<label class="block"><input type="checkbox" wire:model="answers.{{ $q['id'] }}" value="{{ $option }}"> {{ $option }}</label>@endforeach
      @break
     @case('photo') @case('signature')
      @php($ev = $evidence[$q['id']] ?? null)
      @if(is_array($ev) && isset($ev['data']))
       <img alt="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.saved_evidence') }}" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $ev['data'] }}">
       <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.saved') }} {{ $ev['received_at'] }} · SHA-256: {{ $ev['sha256'] }}</p>
       <x-filament::button color="danger" wire:click="saveEvidence('{{ $q['id'] }}', null)" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.remove_saved_evidence') }}">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.remove_evidence') }}</x-filament::button>
      @endif
      <div wire:ignore x-data="{ busy:false, message:'', drawing:false, ink:false, async send(data){this.busy=true;this.message='';try{await $wire.saveEvidence('{{ $q['id'] }}',data)}catch(e){this.message=@js(__('inspection-execution.evidence_could_not_be_saved'))}finally{this.busy=false}}, point(e){let c=this.$refs.pad,r=c.getBoundingClientRect();return [(e.clientX-r.left)*c.width/r.width,(e.clientY-r.top)*c.height/r.height]}, start(e){let c=this.$refs.pad,ctx=c.getContext('2d'),p=this.point(e);c.setPointerCapture(e.pointerId);ctx.beginPath();ctx.moveTo(...p);this.drawing=true}, move(e){if(!this.drawing)return;let ctx=this.$refs.pad.getContext('2d');ctx.strokeStyle='#111';ctx.lineWidth=3;ctx.lineCap='round';ctx.lineTo(...this.point(e));ctx.stroke();this.ink=true}, clear(){let c=this.$refs.pad;c.getContext('2d').clearRect(0,0,c.width,c.height);this.ink=false} }">
       @if($q['type']==='photo')
        <input type="file" accept="image/jpeg,image/png,image/webp" capture="environment" :disabled="busy" @change="let f=$event.target.files[0]; if(!f)return; if(f.size>5000000){message=@js(__('inspection-execution.maximum_5_mb'));return} let r=new FileReader();r.onload=()=>send(r.result);r.readAsDataURL(f)">
       @else
        <canvas x-ref="pad" width="640" height="240" style="width:100%;max-width:640px;background:white;border:1px solid #999;touch-action:none" @pointerdown="start($event)" @pointermove="move($event)" @pointerup="drawing=false" @pointercancel="drawing=false"></canvas>
        <button type="button" @click="clear()" :disabled="busy">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.clear_pad') }}</button>
        <button type="button" @click="send($refs.pad.toDataURL('image/png'))" :disabled="busy || !ink">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.save_signature') }}</button>
       @endif
       <p x-show="busy">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.saving_evidence') }}</p><p x-text="message"></p>
      </div>
      @error('evidence') <p>{{ \App\Support\Ui\InspectionExecutionLabels::message($message) }}</p> @enderror
      @break
     @default <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.unsupported_question_type') }}</p>
    @endswitch
    @error("answers.".$q['id']) <p class="text-danger-600">{{ \App\Support\Ui\InspectionExecutionLabels::message($message) }}</p> @enderror
   </fieldset>
  @endforeach
  @error('answers') <p>{{ \App\Support\Ui\InspectionExecutionLabels::message($message) }}</p> @enderror
  <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.saved_progress') }} {{ $summary['answered'] ?? 0 }}/{{ $summary['total'] ?? 0 }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.required_missing') }} {{ $summary['missing'] ?? 0 }}</p>
  <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.provisional_score') }} {{ $summary['score'] ?? __('inspection-execution.not_scored') }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.pass') }}: {{ $summary['pass'] ?? 0 }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.fail') }}: {{ $summary['fail'] ?? 0 }} · N/A: {{ $summary['na'] ?? 0 }}</p>
  <section class="rounded-xl border p-4 space-y-3">
   <h3 class="font-semibold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.provisional_findings') }} ({{ count($summary['findings'] ?? []) }})</h3>
   <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.based_on_saved_answers_only_save_draft_to_refresh_these_are_not_official_findings') }}</p>
   @forelse($summary['findings'] ?? [] as $finding)
    <div class="rounded border p-3 space-y-1" wire:key="finding-{{ $finding['question_id'] }}">
     <p class="font-semibold">{{ $finding['position'] }}. {{ $finding['label'] }}</p>
     <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.reason') }} {{ \App\Support\Ui\InspectionExecutionLabels::state($finding['reason']) }}</p>
     <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.actual') }} {{ $finding['actual'] }} {{ $finding['reference']['unit'] ?? '' }}</p>
     @foreach($finding['reference'] as $key => $reference)
      @if($key !== 'unit')<p>{{ \App\Support\Ui\InspectionExecutionLabels::state($key) }}: {{ $reference }}</p>@endif
     @endforeach
     <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.severity_unclassified_requires_review') }}</p>
     <p>{{ \App\Support\Ui\InspectionExecutionLabels::message($finding['recommended_action']) }}</p>
    </div>
   @empty
    <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.no_nonconformities_detected_in_saved_answers_this_does_not_mean_the_inspection_is_complete') }}</p>
   @endforelse
  </section>
  <x-filament::button wire:click="saveDraft" wire:loading.attr="disabled">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.save_draft') }}</x-filament::button>
  <section class="rounded-xl border p-4 space-y-2" x-data="{sample:'',qr:'',message:'',busy:false, locate(){this.sample='';this.message=@js(__('inspection-execution.acquiring_location'));if(!navigator.geolocation){this.message=@js(__('localization.geo_unavailable'));return;}navigator.geolocation.getCurrentPosition(p=>{this.sample=JSON.stringify({latitude:p.coords.latitude,longitude:p.coords.longitude,accuracy_meters:p.coords.accuracy,captured_at:new Date(p.timestamp).toISOString()});this.message=@js(__('inspection-execution.location_acquired'));},()=>this.message=@js(__('inspection-execution.location_unavailable')),{enableHighAccuracy:true,maximumAge:0,timeout:20000})}}">
   <h3 class="font-semibold">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.final_submission') }}</h3><p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.save_draft_first_only_saved_answers_will_be_submitted_acquire_fresh_location_and_scan_the_asset_qr_again') }}</p>
   <button type="button" @click="locate()">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.acquire_submission_location') }}</button><p x-text="message"></p>
   <input type="text" x-model="qr" maxlength="{{ \App\Services\AssetQrPayload::MAX_LENGTH }}" placeholder="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.asset_qr_payload') }}" class="w-full rounded border p-2 bg-transparent">
   <button type="button" :disabled="!sample || busy" @click="if(!confirm(@js(__('inspection-execution.submit_saved_answers_for_review'))))return;busy=true;try{await $wire.submitInspection(sample,qr)}finally{busy=false;sample=''}">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.submit_saved_inspection') }}</button>
  </section>
  <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.back_to_tasks') }}</x-filament::button>
 </div>
</x-filament-panels::page>
