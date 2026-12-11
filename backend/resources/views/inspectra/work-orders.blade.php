<x-filament-panels::page>
<a href="{{ \App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index') }}">Back to registry</a>
@if($manage)
<x-filament::section heading="SLA policy (calendar hours)"><form wire:submit="saveSla" class="space-y-3">@foreach(\App\Services\WorkOrderSla::DEFAULTS as $level=>$default)<label>{{ ucfirst($level) }} <input type="number" min="1" max="8760" required wire:model="slaPolicy.{{ $level }}"></label>@endforeach<x-filament::button type="submit">Save SLA policy</x-filament::button><p>Applies to new work orders only. Critical hazards require immediate protective action.</p></form></x-filament::section>
@endif
@if($rows && $manage)
<x-filament::section heading="Create grouped work order">
@foreach($rows as $row)<div>{{ $row['asset'] }} — {{ $row['question'] }} — {{ $row['severity'] }} — {{ $row['ready'] ? 'Ready' : 'Not eligible' }}</div>@endforeach
<form wire:submit="createOrder" class="space-y-4">
<label>Title <input class="w-full rounded border" wire:model="workOrderTitle" required maxlength="150"></label>
<label>Description <textarea class="w-full rounded border" wire:model="description" required maxlength="2000"></textarea></label>
<label>PIC <select class="w-full rounded border" wire:model="pic" required><option value="">Select PIC</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label><input type="checkbox" wire:model="confirmed"> I reviewed every item and confirm this assignment.</label>
<x-filament::button type="submit" :disabled="collect($rows)->contains(fn($r)=>!$r['ready'])" wire:loading.attr="disabled">Create work order</x-filament::button>
</form></x-filament::section>
@endif
<x-filament::section heading="Work orders"><label><input type="checkbox" wire:model.live="mine"> My work orders</label>
@forelse($orders as $o)<div class="py-2"><button type="button" wire:click="openOrder('{{ $o->id }}')">{{ $o->number }} — {{ $o->title }} — {{ $o->priority }} — {{ $o->status }}</button></div>@empty<p>No work orders.</p>@endforelse</x-filament::section>
@if($detail)
<x-filament::section :heading="$detail['order']->title">
<p>{{ $detail['order']->number }} · {{ $detail['order']->status }} · PIC #{{ $detail['order']->assigned_user_id }}</p><p>{{ $detail['order']->description }}</p>
<p>Outstanding deadline: {{ $detail['deadline'] ?? "None" }} UTC</p>
@php($canUpdate=$detail['order']->status==='in_progress' && (int)$detail['order']->assigned_user_id===(int)auth()->id())
<p>Remediated {{ $detail['progress'] }} / {{ count($detail['items']) }} · {{ round(100*$detail['progress']/max(1,count($detail['items']))) }}%</p>
<progress class="w-full" max="{{ max(1,count($detail['items'])) }}" value="{{ $detail['progress'] }}"></progress>
@foreach($detail['items'] as $i)<div class="border rounded p-3">@if($canUpdate && $i->current && in_array($i->status,['assigned','in_progress'],true))<label><input type="checkbox" wire:model="selectedItems" value="{{ $i->id }}"> Select item</label>@endif<p>Finding {{ $i->finding_id }} · {{ $i->status }} · Plan revision {{ $i->plan_revision }}</p><p>Original deadline: {{ $i->original_due_at }} UTC · Current deadline: {{ $i->due_at }} UTC · {{ $i->sla_state }}</p><p>Remaining hours: {{ $i->remediated_at || !$i->due_at ? '—' : round(now('UTC')->diffInHours(\Illuminate\Support\Carbon::parse($i->due_at,'UTC'),false),1) }} · Recorded breach: {{ $i->sla_breached_at ?? '—' }}</p>@unless($i->current)<p>Outdated plan — do not proceed.</p>@endunless @foreach(\App\Services\FindingActionPlanning::FIELDS as $f)<p><strong>{{ str_replace('_',' ',$f) }}:</strong> {{ $i->plan->$f }}</p>@endforeach</div>@endforeach
<h3>Remediation evidence</h3>
@foreach($detail['items'] as $item)
<div class="border rounded p-3"><p>Item {{ $item->id }} · {{ $item->status }}</p>
@foreach($evidence as $ev) @if($ev->item_id===$item->id)<p>Attempt {{ $ev->attempt }} · {{ $ev->kind }} · {{ $ev->created_at }} UTC · PIC #{{ $ev->actor_id }} · {{ $ev->bytes }} bytes <button type="button" wire:click="viewEvidence('{{ $ev->id }}')">View photo</button></p>@endif @endforeach
@if($canUpdate && $item->current && in_array($item->status,['assigned','in_progress'],true))
<div x-data="{busy:false,error:''}"><label>Upload {{ $item->status==='assigned'?'before':'after' }} photo <input type="file" accept="image/jpeg,image/png,image/webp" :disabled="busy" x-on:change="async e => {const f=e.target.files[0]; if(!f)return; if(f.size>5000000){error='Maximum 5 MB';return;} busy=true;error='';try{const data=await new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(f)});await $wire.uploadEvidence('{{ $item->id }}','{{ $item->status==='assigned'?'before':'after' }}',data);}catch(err){error='Upload failed. Check photo and reload if needed.';}finally{busy=false;e.target.value='';}}"></label><p x-text="error"></p></div>
@endif</div>@endforeach
@if($evidencePreview)<img src="{{ $evidencePreview }}" alt="Remediation evidence" class="max-w-full max-h-96">@endif
@if($canUpdate)
<div class="space-y-3"><label>Remediation notes <textarea class="w-full rounded border" wire:model="itemNotes" maxlength="2000"></textarea></label>
<label><input type="checkbox" wire:model="itemConfirmed"> I confirm the selected items and notes.</label>
<x-filament::button wire:click="updateItems('start')" wire:loading.attr="disabled">Start selected items</x-filament::button>
<x-filament::button wire:click="updateItems('complete')" wire:loading.attr="disabled">Mark selected remediated</x-filament::button></div>
@endif
@if($manage && in_array($detail['order']->status,['assigned','in_progress'],true))<form wire:submit="extendSla" class="space-y-3"><label>Item <select wire:model="extensionItem" required><option value="">Select item</option>@foreach($detail['items'] as $i)@if(in_array($i->status,['assigned','in_progress'],true))<option value="{{ $i->id }}">{{ $i->finding_id }}</option>@endif @endforeach</select></label><label>Additional hours <input type="number" min="1" max="8760" wire:model="extensionHours" required></label><label>Reason <textarea wire:model="extensionReason" required maxlength="2000"></textarea></label><x-filament::button type="submit" wire:confirm="Extend this deadline?">Extend deadline</x-filament::button></form>@endif
<h3>Supervisor verification</h3>
@if($manage && (int)$detail['order']->assigned_user_id!==(int)auth()->id())
@foreach($detail['items'] as $i)@if($i->status==='remediated')<div><label><input type="checkbox" wire:model="reviewItems" value="{{ $i->id }}"> Finding {{ $i->finding_id }} · attempt {{ $i->attempt }}</label><p>Acceptance criteria: {{ $i->plan->acceptance_criteria }}</p>@foreach($detail['itemEvents'] as $event)@if($event->item_id===$i->id && $event->to_status==='remediated')<p>{{ $event->created_at }} — {{ $event->notes }}</p>@endif @endforeach</div>@endif @endforeach
@if(collect($detail['items'])->contains(fn($i)=>$i->status==='remediated'))<label>Review notes <textarea wire:model="reviewNotes" maxlength="2000"></textarea></label><label><input type="checkbox" wire:model="reviewConfirmed"> I reviewed the selected items, evidence and acceptance criteria.</label><x-filament::button wire:click="reviewItemsAction('verify')" wire:loading.attr="disabled">Verify and close selected findings</x-filament::button><x-filament::button wire:click="reviewItemsAction('return')" wire:loading.attr="disabled">Return selected for rework</x-filament::button>@endif
@endif
<h3>Verification history</h3>@foreach($reviews as $r)<p>{{ $r->created_at }} UTC · {{ $r->item_id }} · Attempt {{ $r->attempt }} · {{ $r->decision }} · Reviewer #{{ $r->reviewer_id }} · {{ $r->notes }}</p>@endforeach
<h3>SLA extension history</h3>@foreach($detail['extensions'] as $e)<p>{{ $e->item_id }} · {{ $e->old_due_at }} → {{ $e->new_due_at }} UTC · actor #{{ $e->actor_id }} · {{ $e->reason }}</p>@endforeach
<h3>Item history</h3>@foreach($detail['itemEvents'] as $event)<p>{{ $event->created_at }} UTC — Item {{ $event->item_id }} — {{ $event->from_status }} → {{ $event->to_status }} — actor #{{ $event->actor_id }} — {{ $event->notes }}</p>@endforeach
@if($detail['order']->status==='assigned')
@if((int)$detail['order']->assigned_user_id===(int)auth()->id())<x-filament::button wire:click="startOrder" wire:confirm="Start this work order?">Start work</x-filament::button>@endif
@if($manage)<form wire:submit="reassignOrder" class="space-y-3"><label>New PIC <select wire:model="pic" required><option value="">Select PIC</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label><label>Reason <textarea wire:model="notes" required maxlength="2000"></textarea></label><x-filament::button type="submit">Reassign</x-filament::button></form>@endif
@endif
<h3>Assignment history</h3>@foreach($detail['events'] as $event)<p>{{ $event->created_at }} UTC — {{ $event->event }} — actor #{{ $event->actor_id }} — PIC #{{ $event->assigned_user_id }} — {{ $event->notes }}</p>@endforeach
</x-filament::section>@endif
@foreach($errors->all() as $error)<p class="text-danger-600">{{ $error }}</p>@endforeach
</x-filament-panels::page>
