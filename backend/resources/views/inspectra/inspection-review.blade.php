<x-filament-panels::page>
 <h2>{{ $snapshot['title'] }} — {{ __('inspection-execution.revision') }} {{ $submission->revision }}</h2>
 <p>{{ __('inspection-execution.score') }} {{ $summary['score'] ?? __('inspection-execution.not_scored') }} · {{ __('inspection-execution.pass') }}: {{ $summary['pass'] }} · {{ __('inspection-execution.fail') }}: {{ $summary['fail'] }} · N/A: {{ $summary['na'] }}</p>
 @foreach($snapshot['questions'] as $q)
 <section class="rounded border p-3"><h3>{{ $q['label'] }}</h3>
 @php($v=$answers[$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 <img alt="{{ __('inspection-execution.evidence') }}" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $evidence[$q['id']]['data']??'' }}"><p>SHA-256: {{ $v['sha256'] }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v===null ? __('inspection-execution.not_answered') : (in_array($q['type'], ['pass_fail_na','boolean','severity'],true) ? \App\Support\Ui\InspectionExecutionLabels::state($v) : $v)) }}</p> @endif
 </section>
 @endforeach
 <h3>{{ __('inspection-execution.findings') }} ({{ count($findings) }})</h3>
 @foreach($findings as $f)<p>{{ $f['label'] }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['reason']) }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['severity']) }}</p>@endforeach
 <textarea wire:model="notes" maxlength="2000" class="w-full rounded border p-2 bg-transparent" placeholder="{{ __('inspection-execution.review_notes_required_for_return') }}"></textarea>
 @error('notes')<p>{{ \App\Support\Ui\InspectionExecutionLabels::message($message) }}</p>@enderror
 <x-filament::button wire:click="decide('approve')" wire:confirm="{{ __('inspection-execution.approve_this_revision') }}">{{ __('inspection-execution.approve_inspection') }}</x-filament::button>
 <x-filament::button color="danger" wire:click="decide('return')" wire:confirm="{{ __('inspection-execution.return_for_correction') }}">{{ __('inspection-execution.return_for_correction') }}</x-filament::button>
</x-filament-panels::page>
