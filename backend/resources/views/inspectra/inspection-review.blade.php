<x-filament-panels::page>
 <h2>{{ $snapshot['title'] }} — {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.revision') }} {{ \App\Support\Ui\LocaleFormat::numeric($submission->revision,0) }}</h2>
 <p>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.score') }} {{ ($summary['score'] ?? null) === null ? __('inspection-execution.not_scored') : \App\Support\Ui\LocaleFormat::percent($summary['score']) }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.pass') }}: {{ \App\Support\Ui\LocaleFormat::numeric($summary['pass'],0) }} · {{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.fail') }}: {{ \App\Support\Ui\LocaleFormat::numeric($summary['fail'],0) }} · N/A: {{ \App\Support\Ui\LocaleFormat::numeric($summary['na'],0) }}</p>
 @if(($summary['fail'] ?? 0)>0)
 <div class="rounded-lg border border-danger-400 bg-danger-50 p-4 dark:bg-gray-900">
   <p class="font-semibold text-danger-700 dark:text-danger-400">{{ __('asset-report.review_anomaly') }}</p>
   <p class="text-sm">{{ __('asset-report.review_help') }}</p>
 </div>
 @endif
 @foreach($snapshot['questions'] as $q)
 <section class="rounded border p-3"><h3>{{ $q['label'] }}</h3>
 @php($v=$answers[$q['id']]??null)
 @if(in_array($q['type'],['photo','signature'],true) && is_array($v))
 <img alt="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.evidence') }}" style="max-width:100%;max-height:320px" src="data:image/jpeg;base64,{{ $evidence[$q['id']]['data']??'' }}"><p>SHA-256: {{ $v['sha256'] }}</p>
 @else <p>{{ is_array($v)?json_encode($v):($v===null ? __('inspection-execution.not_answered') : (in_array($q['type'], ['pass_fail_na','boolean','severity'],true) ? \App\Support\Ui\InspectionExecutionLabels::state($v) : $v)) }}</p> @endif
 </section>
 @endforeach
 <h3>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.findings') }} ({{ count($findings) }})</h3>
 @foreach($findings as $f)<p>{{ $f['label'] }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['reason']) }} — {{ \App\Support\Ui\InspectionExecutionLabels::state($f['severity']) }}</p>@endforeach
 <textarea wire:model="notes" maxlength="2000" class="w-full rounded border p-2 bg-transparent" placeholder="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.review_notes_required_for_return') }}"></textarea>
 @error('notes')<p>{{ \App\Support\Ui\InspectionExecutionLabels::message($message) }}</p>@enderror
 <x-filament::button wire:click="decide('approve')" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.approve_this_revision') }}">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.approve_inspection') }}</x-filament::button>
 <x-filament::button color="danger" wire:click="decide('return')" wire:confirm="{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.return_for_correction') }}">{{ \App\Support\Ui\TranslationMonitor::translate('inspection-execution.return_for_correction') }}</x-filament::button>
</x-filament-panels::page>
