<x-filament-panels::page>
 <div class="space-y-4" x-data="{ answers: {} }">
  <h2 class="text-xl font-bold">{{ $snapshot['title'] }}</h2>
  <p>Version {{ $snapshot['version'] }} · Preview only — answers are not saved.</p>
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
       <label class="block"><input type="radio" name="{{ $id }}" value="{{ $value }}"> {{ $label }}</label>
      @endforeach
      @break
     @case('number')
      <input aria-label="{{ $q['label'] }}" type="number" step="any" class="rounded border p-2 bg-transparent"> {{ $c['unit'] ?? '' }}
      @if(isset($c['min']) || isset($c['max']))<p>Reference range: {{ $c['min'] ?? '—' }} to {{ $c['max'] ?? '—' }}</p>@endif
      @break
     @case('text')
      <input aria-label="{{ $q['label'] }}" type="text" maxlength="{{ $c['max_length'] ?? 255 }}" class="w-full rounded border p-2 bg-transparent">
      @break
     @case('textarea')
      <textarea aria-label="{{ $q['label'] }}" maxlength="{{ $c['max_length'] ?? 5000 }}" class="w-full rounded border p-2 bg-transparent"></textarea>
      @break
     @case('date')
      <input aria-label="{{ $q['label'] }}" type="date" class="rounded border p-2 bg-transparent">
      @break
     @case('single_select')
      <select aria-label="{{ $q['label'] }}" class="w-full rounded border p-2 bg-transparent"><option value="">Choose an option</option>@foreach(explode("\n",$c['options']??'') as $option)<option>{{ $option }}</option>@endforeach</select>
      @break
     @case('multiple_select')
      @foreach(explode("\n",$c['options']??'') as $option)<label class="block"><input type="checkbox"> {{ $option }}</label>@endforeach
      @break
     @case('photo') @case('signature')
      <p>Evidence capture will be available in Alpha.5.</p>
      @break
     @default <p>Unsupported question type.</p>
    @endswitch
   </fieldset>
  @endforeach
  <p>Answers are temporary and will be lost when leaving this page.</p>
  <x-filament::button tag="a" :href="\App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index')">Back to tasks</x-filament::button>
 </div>
</x-filament-panels::page>
