<x-filament-panels::page>
<a href="{{ \App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index') }}">{{ __('findings.back_to_registry') }}</a>
@if($manage)
<x-filament::section :heading="__('work-orders.sla_policy_calendar_hours')"><form wire:submit="saveSla" class="space-y-3">@foreach(\App\Services\WorkOrderSla::DEFAULTS as $level=>$default)<label>{{ \App\Support\Ui\FindingLabels::state(ucfirst($level)) }} <input type="number" min="1" max="8760" required wire:model="slaPolicy.{{ $level }}"></label>@endforeach<x-filament::button type="submit">{{ __('work-orders.save_sla_policy') }}</x-filament::button><p>{{ __('work-orders.applies_to_new_work_orders_only_critical_hazards_require_immediate_protective_action') }}</p></form></x-filament::section>
@endif
@if($rows && $manage)
<x-filament::section :heading="__('findings.create_grouped_work_order')">
@foreach($rows as $row)<div>{{ $row['asset'] }} — {{ $row['question'] }} — {{ \App\Support\Ui\FindingLabels::state($row['severity']) }} — {{ $row['ready'] ? 'Ready' : 'Not eligible' }}</div>@endforeach
<form wire:submit="createOrder" class="space-y-4">
<label>{{ __('work-orders.title') }} <input class="w-full rounded border" wire:model="workOrderTitle" required maxlength="150"></label>
<label>{{ __('work-orders.description') }} <textarea class="w-full rounded border" wire:model="description" required maxlength="2000"></textarea></label>
<label>PIC <select class="w-full rounded border" wire:model="pic" required><option value="">{{ __('work-orders.select_pic') }}</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label><input type="checkbox" wire:model="confirmed"> {{ __('work-orders.i_reviewed_every_item_and_confirm_this_assignment') }}</label>
<x-filament::button type="submit" :disabled="collect($rows)->contains(fn($r)=>!$r['ready'])" wire:loading.attr="disabled">{{ __('work-orders.create_work_order') }}</x-filament::button>
</form></x-filament::section>
@endif
<x-filament::section :heading="__('findings.work_orders')"><label><input type="checkbox" wire:model.live="mine"> {{ __('work-orders.my_work_orders') }}</label>
@forelse($orders as $o)<div class="py-2"><button type="button" wire:click="openOrder('{{ $o->id }}')">{{ $o->number }} — {{ $o->title }} — {{ \App\Support\Ui\FindingLabels::state($o->priority) }} — {{ \App\Support\Ui\FindingLabels::state($o->status) }}</button></div>@empty<p>{{ __('work-orders.no_work_orders') }}</p>@endforelse</x-filament::section>
@if($detail)
<x-filament::section :heading="$detail['order']->title">
<p>{{ $detail['order']->number }} · {{ \App\Support\Ui\FindingLabels::state($detail['order']->status) }} · PIC #{{ $detail['order']->assigned_user_id }}</p><p>{{ $detail['order']->description }}</p>
<p>{{ __('work-orders.outstanding_deadline') }} {{ $detail['deadline'] ?? "None" }} UTC</p>
@php($canUpdate=$detail['order']->status==='in_progress' && (int)$detail['order']->assigned_user_id===(int)auth()->id())
<p>{{ __('work-orders.remediated') }} {{ $detail['progress'] }} / {{ count($detail['items']) }} · {{ round(100*$detail['progress']/max(1,count($detail['items']))) }}%</p>
<progress class="w-full" max="{{ max(1,count($detail['items'])) }}" value="{{ $detail['progress'] }}"></progress>
@foreach($detail['items'] as $i)<div class="border rounded p-3">@if($canUpdate && $i->current && in_array($i->status,['assigned','in_progress'],true))<label><input type="checkbox" wire:model="selectedItems" value="{{ $i->id }}"> {{ __('work-orders.select_item') }}</label>@endif<p>{{ __('work-orders.finding') }} {{ $i->finding_id }} · {{ \App\Support\Ui\FindingLabels::state($i->status) }} · {{ __('localization.plan_revision') }} {{ $i->plan_revision }}</p><p>{{ __('work-orders.original_deadline') }} {{ $i->original_due_at }} UTC · {{ __('localization.current_deadline') }}: {{ $i->due_at }} UTC · {{ \App\Support\Ui\FindingLabels::state($i->sla_state) }}</p><p>{{ __('work-orders.remaining_hours') }} {{ $i->remediated_at || !$i->due_at ? '—' : round(now('UTC')->diffInHours(\Illuminate\Support\Carbon::parse($i->due_at,'UTC'),false),1) }} · {{ __('localization.recorded_breach') }}: {{ $i->sla_breached_at ?? '—' }}</p>@unless($i->current)<p>{{ __('work-orders.outdated_plan_do_not_proceed') }}</p>@endunless @foreach(\App\Services\FindingActionPlanning::FIELDS as $f)<p><strong>{{ __('findings.' . $f) }}:</strong> {{ $i->plan->$f }}</p>@endforeach</div>@endforeach
<h3>{{ __('work-orders.remediation_evidence') }}</h3>
@foreach($detail['items'] as $item)
<div class="border rounded p-3"><p>{{ __('work-orders.item') }} {{ $item->id }} · {{ \App\Support\Ui\FindingLabels::state($item->status) }}</p>
@foreach($evidence as $ev) @if($ev->item_id===$item->id)<p>{{ __('findings.attempt') }} {{ $ev->attempt }} · {{ \App\Support\Ui\FindingLabels::state($ev->kind) }} · {{ $ev->created_at }} UTC · PIC #{{ $ev->actor_id }} · {{ $ev->bytes }} bytes <button type="button" wire:click="viewEvidence('{{ $ev->id }}')">{{ __('work-orders.view_photo') }}</button></p>@endif @endforeach
@if($canUpdate && $item->current && in_array($item->status,['assigned','in_progress'],true))
<div x-data="{busy:false,error:''}"><label>Upload {{ $item->status==='assigned'?'before':'after' }} photo <input type="file" accept="image/jpeg,image/png,image/webp" :disabled="busy" x-on:change="async e => {const f=e.target.files[0]; if(!f)return; if(f.size>5000000){error='Maximum 5 MB';return;} busy=true;error='';try{const data=await new Promise((resolve,reject)=>{const r=new FileReader();r.onload=()=>resolve(r.result);r.onerror=reject;r.readAsDataURL(f)});await $wire.uploadEvidence('{{ $item->id }}','{{ $item->status==='assigned'?'before':'after' }}',data);}catch(err){error='Upload failed. Check photo and reload if needed.';}finally{busy=false;e.target.value='';}}"></label><p x-text="error"></p></div>
@endif</div>@endforeach
@if($evidencePreview)<img src="{{ $evidencePreview }}" :alt="__('work-orders.remediation_evidence')" class="max-w-full max-h-96">@endif
@if($canUpdate)
<div class="space-y-3"><label>{{ __('work-orders.remediation_notes') }} <textarea class="w-full rounded border" wire:model="itemNotes" maxlength="2000"></textarea></label>
<label><input type="checkbox" wire:model="itemConfirmed"> {{ __('work-orders.i_confirm_the_selected_items_and_notes') }}</label>
<x-filament::button wire:click="updateItems('start')" wire:loading.attr="disabled">{{ __('work-orders.start_selected_items') }}</x-filament::button>
<x-filament::button wire:click="updateItems('complete')" wire:loading.attr="disabled">{{ __('work-orders.mark_selected_remediated') }}</x-filament::button></div>
@endif
@if($manage && in_array($detail['order']->status,['assigned','in_progress'],true))<form wire:submit="extendSla" class="space-y-3"><label>{{ __('work-orders.item') }} <select wire:model="extensionItem" required><option value="">{{ __('work-orders.select_item') }}</option>@foreach($detail['items'] as $i)@if(in_array($i->status,['assigned','in_progress'],true))<option value="{{ $i->id }}">{{ $i->finding_id }}</option>@endif @endforeach</select></label><label>{{ __('work-orders.additional_hours') }} <input type="number" min="1" max="8760" wire:model="extensionHours" required></label><label>{{ __('findings.reason') }} <textarea wire:model="extensionReason" required maxlength="2000"></textarea></label><x-filament::button type="submit" wire:confirm="{{ __('work-orders.extend_this_deadline') }}">{{ __('work-orders.extend_deadline') }}</x-filament::button></form>@endif
<h3>{{ __('work-orders.supervisor_verification') }}</h3>
@if($manage && (int)$detail['order']->assigned_user_id!==(int)auth()->id())
@foreach($detail['items'] as $i)@if($i->status==='remediated')<div><label><input type="checkbox" wire:model="reviewItems" value="{{ $i->id }}"> {{ __('work-orders.finding') }} {{ $i->finding_id }} · attempt {{ $i->attempt }}</label><p>Acceptance criteria: {{ $i->plan->acceptance_criteria }}</p>@foreach($detail['itemEvents'] as $event)@if($event->item_id===$i->id && $event->to_status==='remediated')<p>{{ $event->created_at }} — {{ $event->notes }}</p>@endif @endforeach</div>@endif @endforeach
@if(collect($detail['items'])->contains(fn($i)=>$i->status==='remediated'))<label>{{ __('work-orders.review_notes') }} <textarea wire:model="reviewNotes" maxlength="2000"></textarea></label><label><input type="checkbox" wire:model="reviewConfirmed"> {{ __('work-orders.i_reviewed_the_selected_items_evidence_and_acceptance_criteria') }}</label><x-filament::button wire:click="reviewItemsAction('verify')" wire:loading.attr="disabled">{{ __('work-orders.verify_and_close_selected_findings') }}</x-filament::button><x-filament::button wire:click="reviewItemsAction('return')" wire:loading.attr="disabled">{{ __('work-orders.return_selected_for_rework') }}</x-filament::button>@endif
@endif
<h3>{{ __('work-orders.verification_history') }}</h3>@foreach($reviews as $r)<p>{{ $r->created_at }} UTC · {{ $r->item_id }} · Attempt {{ $r->attempt }} · {{ \App\Support\Ui\FindingLabels::state($r->decision) }} · Reviewer #{{ $r->reviewer_id }} · {{ $r->notes }}</p>@endforeach
<h3>{{ __('work-orders.sla_extension_history') }}</h3>@foreach($detail['extensions'] as $e)<p>{{ $e->item_id }} · {{ $e->old_due_at }} → {{ $e->new_due_at }} UTC · actor #{{ $e->actor_id }} · {{ $e->reason }}</p>@endforeach
<h3>{{ __('work-orders.item_history') }}</h3>@foreach($detail['itemEvents'] as $event)<p>{{ $event->created_at }} UTC — Item {{ $event->item_id }} — {{ \App\Support\Ui\FindingLabels::state($event->from_status) }} → {{ \App\Support\Ui\FindingLabels::state($event->to_status) }} — actor #{{ $event->actor_id }} — {{ $event->notes }}</p>@endforeach
@if($detail['order']->status==='assigned')
@if((int)$detail['order']->assigned_user_id===(int)auth()->id())<x-filament::button wire:click="startOrder" wire:confirm="{{ __('work-orders.start_this_work_order') }}">{{ __('work-orders.start_work') }}</x-filament::button>@endif
@if($manage)<form wire:submit="reassignOrder" class="space-y-3"><label>{{ __('work-orders.new_pic') }} <select wire:model="pic" required><option value="">{{ __('work-orders.select_pic') }}</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label><label>{{ __('findings.reason') }} <textarea wire:model="notes" required maxlength="2000"></textarea></label><x-filament::button type="submit">{{ __('work-orders.reassign') }}</x-filament::button></form>@endif
@endif
<h3>{{ __('work-orders.assignment_history') }}</h3>@foreach($detail['events'] as $event)<p>{{ $event->created_at }} UTC — {{ $event->event }} — actor #{{ $event->actor_id }} — PIC #{{ $event->assigned_user_id }} — {{ $event->notes }}</p>@endforeach
</x-filament::section>@endif
@foreach($errors->all() as $error)<p class="text-danger-600">{{ $error }}</p>@endforeach
</x-filament-panels::page>
