<x-filament-panels::page>
<a href="{{ \App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('index') }}">Back to registry</a>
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
@foreach($detail['items'] as $i)<div class="border rounded p-3"><p>Finding {{ $i->finding_id }} · {{ $i->status }} · Plan revision {{ $i->plan_revision }}</p>@unless($i->current)<p>Outdated plan — do not proceed.</p>@endunless @foreach(\App\Services\FindingActionPlanning::FIELDS as $f)<p><strong>{{ str_replace('_',' ',$f) }}:</strong> {{ $i->plan->$f }}</p>@endforeach</div>@endforeach
@if($detail['order']->status==='assigned')
@if((int)$detail['order']->assigned_user_id===(int)auth()->id())<x-filament::button wire:click="startOrder" wire:confirm="Start this work order?">Start work</x-filament::button>@endif
@if($manage)<form wire:submit="reassignOrder" class="space-y-3"><label>New PIC <select wire:model="pic" required><option value="">Select PIC</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label><label>Reason <textarea wire:model="notes" required maxlength="2000"></textarea></label><x-filament::button type="submit">Reassign</x-filament::button></form>@endif
@endif
<h3>Assignment history</h3>@foreach($detail['events'] as $event)<p>{{ $event->created_at }} UTC — {{ $event->event }} — actor #{{ $event->actor_id }} — PIC #{{ $event->assigned_user_id }} — {{ $event->notes }}</p>@endforeach
</x-filament::section>@endif
@foreach($errors->all() as $error)<p class="text-danger-600">{{ $error }}</p>@endforeach
</x-filament-panels::page>
