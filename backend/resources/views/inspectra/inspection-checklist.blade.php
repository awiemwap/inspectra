<x-filament-panels::page>
 <div class="space-y-4">
  <h2 class="text-xl font-bold">{{ $snapshot['title'] }}</h2>
  <p>Version {{ $snapshot['version'] }} · Draft mode — save before leaving.</p>
  <p class="whitespace-pre-wrap">{{ $snapshot['instructions'] ?? '' }}</p>
  @foreach($snapshot['questions'] as $q)
   @php($c = $q['config'] ?? [])
   @php($id = 'question-'.$q['id'])
   <fieldset class="rounded-xl border p-4 space-y-2" wire:key="{{ $id }}">
    <legend class="font-semibold">{{ $q['position'] }}. {{ $q['label'] }} {{ $q['is_required'] ? '*' : '' }}</legend>
    @switch($q['type'])
     @case('pass_fail_na') @case('boolean') @case('severity')
      @php($options = match($q['type']) {'boolean'=>['yes'=>'Yes','no'=>'No'],'severity'=>['low'=>'Low','medium'=>'Medium','high'=>'High','critical'=>'Critical'],default=>($c['allow_na']??true)?['pass'=>'Pass','fail'=>'Fail','na'=>'N/A']:['pass'=>'Pass','fail'=>'Fail']})
      @foreach($options as $value=>$label)
       <label class="block"><input type="radio" wire:model="answers.{{ $q['id'] }}" name="{{ $id }}" value="{{ $value }}"> {{ $label }}</label>
      @endforeach
      @break
     @case('number')
      <input wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" type="number" step="any" class="rounded border p-2 bg-transparent"> {{ $c['unit'] ?? '' }}
      @if(isset($c['min']) || isset($c['max']))<p>Reference range: {{ $c['min'] ?? '—' }} to {{ $c['max'] ?? '—' }}</p>@endif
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
      <select wire:model="answers.{{ $q['id'] }}" aria-label="{{ $q['label'] }}" class="w-full rounded border p-2 bg-transparent"><option value="">Choose an option</option>@foreach(explode("\n",$c['options']??'') as $option)<option>{{ $option }}</option>@endforeach</select>
      @break
     @case('multiple_select')
      @foreach(explode("\n",$c['options']??'') as $option)<label class="block"><input type="checkbox" wire:model="answers.{{ $q['id'] }}" value="{{ $option }}"> {{ $option }}</label>@endforeach
      @break
     @case('photo') @case('signature')
      @php($ev = $evidence[$q['id']] ?? null)
      @if(is_array($ev) && isset($ev['data']))
       <img alt="Saved evidence" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $ev['data'] }}">
       <p>Saved: {{ $ev['received_at'] }} · SHA-256: {{ $ev['sha256'] }}</p>
       <x-filament::button color="danger" wire:click="saveEvidence('{{ $q['id'] }}', null)" wire:confirm="Remove saved evidence?">Remove evidence</x-filament::button>
      @endif
      <div wire:ignore x-data="{ busy:false, message:'', drawing:false, ink:false, async send(data){this.busy=true;this.message='';try{await $wire.saveEvidence('{{ $q['id'] }}',data)}catch(e){this.message='Evidence could not be saved.'}finally{this.busy=false}}, point(e){let c=this.$refs.pad,r=c.getBoundingClientRect();return [(e.clientX-r.left)*c.width/r.width,(e.clientY-r.top)*c.height/r.height]}, start(e){let c=this.$refs.pad,ctx=c.getContext('2d'),p=this.point(e);c.setPointerCapture(e.pointerId);ctx.beginPath();ctx.moveTo(...p);this.drawing=true}, move(e){if(!this.drawing)return;let ctx=this.$refs.pad.getContext('2d');ctx.strokeStyle='#111';ctx.lineWidth=3;ctx.lineCap='round';ctx.lineTo(...this.point(e));ctx.stroke();this.ink=true}, clear(){let c=this.$refs.pad;c.getContext('2d').clearRect(0,0,c.width,c.height);this.ink=false} }">
       @if($q['type']==='photo')
        <input type="file" accept="image/jpeg,image/png,image/webp" capture="environment" :disabled="busy" @change="let f=$event.target.files[0]; if(!f)return; if(f.size>5000000){message='Maximum 5 MB';return} let r=new FileReader();r.onload=()=>send(r.result);r.readAsDataURL(f)">
       @else
        <canvas x-ref="pad" width="640" height="240" style="width:100%;max-width:640px;background:white;border:1px solid #999;touch-action:none" @pointerdown="start($event)" @pointermove="move($event)" @pointerup="drawing=false" @pointercancel="drawing=false"></canvas>
        <button type="button" @click="clear()" :disabled="busy">Clear pad</button>
        <button type="button" @click="send($refs.pad.toDataURL('image/png'))" :disabled="busy || !ink">Save signature</button>
       @endif
       <p x-show="busy">Saving evidence…</p><p x-text="message"></p>
      </div>
      @error('evidence') <p>{{ $message }}</p> @enderror
      @break
     @default <p>Unsupported question type.</p>
    @endswitch
    @error("answers.".$q['id']) <p class="text-danger-600">{{ $message }}</p> @enderror
   </fieldset>
  @endforeach
  @error('answers') <p>{{ $message }}</p> @enderror
  <p>Saved progress: {{ $summary['answered'] ?? 0 }}/{{ $summary['total'] ?? 0 }} · Required missing: {{ $summary['missing'] ?? 0 }}</p>
  <p>Provisional score: {{ $summary['score'] ?? 'Not scored' }} · Pass: {{ $summary['pass'] ?? 0 }} · Fail: {{ $summary['fail'] ?? 0 }} · N/A: {{ $summary['na'] ?? 0 }}</p>
  <section class="rounded-xl border p-4 space-y-3">
   <h3 class="font-semibold">Provisional findings ({{ count($summary['findings'] ?? []) }})</h3>
   <p>Based on saved answers only. Save Draft to refresh. These are not official findings.</p>
   @forelse($summary['findings'] ?? [] as $finding)
    <div class="rounded border p-3 space-y-1" wire:key="finding-{{ $finding['question_id'] }}">
     <p class="font-semibold">{{ $finding['position'] }}. {{ $finding['label'] }}</p>
     <p>Reason: {{ str_replace('_', ' ', $finding['reason']) }}</p>
     <p>Actual: {{ $finding['actual'] }} {{ $finding['reference']['unit'] ?? '' }}</p>
     @foreach($finding['reference'] as $key => $reference)
      @if($key !== 'unit')<p>{{ str_replace('_', ' ', $key) }}: {{ $reference }}</p>@endif
     @endforeach
     <p>Severity: Unclassified — requires review.</p>
     <p>{{ $finding['recommended_action'] }}</p>
    </div>
   @empty
    <p>No nonconformities detected in saved answers. This does not mean the inspection is complete.</p>
   @endforelse
  </section>
  <x-filament::button wire:click="saveDraft" wire:loading.attr="disabled">Save Draft</x-filament::button>
  <section class="rounded-xl border p-4 space-y-2" x-data="{sample:'',qr:'',message:'',busy:false, locate(){this.sample='';this.message='Acquiring location…';navigator.geolocation.getCurrentPosition(p=>{this.sample=JSON.stringify({latitude:p.coords.latitude,longitude:p.coords.longitude,accuracy_meters:p.coords.accuracy,captured_at:new Date(p.timestamp).toISOString()});this.message='Location acquired';},()=>this.message='Location unavailable',{enableHighAccuracy:true,maximumAge:0,timeout:20000})}}">
   <h3 class="font-semibold">Final submission</h3><p>Save Draft first. Only saved answers will be submitted. Acquire fresh location and scan the asset QR again.</p>
   <button type="button" @click="locate()">Acquire submission location</button><p x-text="message"></p>
   <input type="text" x-model="qr" maxlength="77" placeholder="Asset QR payload" class="w-full rounded border p-2 bg-transparent">
   <button type="button" :disabled="!sample || busy" @click="if(!confirm('Submit saved answers for review?'))return;busy=true;try{await $wire.submitInspection(sample,qr)}finally{busy=false;sample=''}">Submit saved inspection</button>
  </section>
  <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">Back to tasks</x-filament::button>
 </div>
</x-filament-panels::page>
