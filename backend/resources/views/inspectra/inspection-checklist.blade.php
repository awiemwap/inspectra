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
      <p>Evidence capture will be available in Alpha.5.</p>
      @break
     @default <p>Unsupported question type.</p>
    @endswitch
    @error("answers.".$q['id']) <p class="text-danger-600">{{ $message }}</p> @enderror
   </fieldset>
  @endforeach
  @error('answers') <p>{{ $message }}</p> @enderror
  <p>Saved progress: {{ $summary['answered'] ?? 0 }}/{{ $summary['total'] ?? 0 }} · Required missing: {{ $summary['missing'] ?? 0 }}</p>
  <p>Provisional score: {{ $summary['score'] ?? 'Not scored' }} · Pass: {{ $summary['pass'] ?? 0 }} · Fail: {{ $summary['fail'] ?? 0 }} · N/A: {{ $summary['na'] ?? 0 }}</p>
  <x-filament::button wire:click="saveDraft" wire:loading.attr="disabled">Save Draft</x-filament::button>
  <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">Back to tasks</x-filament::button>
 </div>
</x-filament-panels::page>
