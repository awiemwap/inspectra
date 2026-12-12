<x-filament-panels::page>
<form wire:submit="applyFilters" class="inspectra-filter-bar">
<label>{{ __('inspectra-ui.from') }}<input type="date" wire:model="from" required class="block rounded border" /></label><label>{{ __('inspectra-ui.to') }}<input type="date" wire:model="to" required class="block rounded border" /></label><label>{{ __('inspectra-ui.area') }}<select wire:model="area" class="block rounded border"><option value="">{{ __('inspectra-ui.all_areas') }}</option>
@foreach($areas as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></label><x-filament::button type="submit">{{ __('inspectra-ui.apply') }}</x-filament::button><x-filament::button type="button" wire:click="export">{{ __('inspectra-ui.export') }}</x-filament::button>
</form>
<p>{{ __('findings.opened_date_cohort_current_status_as_of_now_utc_sla_compliance_excludes_unfinished_items_and_counts_recorded_breaches_as_late') }}</p>
<div class="inspectra-ui inspectra-metric-grid">
@foreach(['total'=>'Total','open'=>'Open','closed'=>'Closed','overdue'=>'Overdue','closure'=>'Closure %','compliance'=>'SLA compliance %','average'=>'Mean remediation hours','rework'=>'Rework %','firstPass'=>'First-pass %'] as $key=>$label)
<x-inspectra.metric :label="__('inspectra-ui.' . $key)" :value="($report[$key] ?? null)" />
@endforeach
</div>
@foreach(['severity'=>'Severity','aging'=>'Open aging (days)','trend'=>'Opened month / currently closed','pic'=>'PIC ID performance','repeat'=>'Recurring asset / question / reason'] as $key=>$label)
<x-filament::section><x-slot name="heading">{{ __('inspectra-ui.' . $key) }}</x-slot>
@if(count($report[$key]) > 0)
@foreach($report[$key] as $k=>$v)
<div class="py-1">{{ $k }}: {{ is_array($v)?implode(' / ', $v):$v }}</div>
@endforeach
@else
<p>{{ __('inspectra-ui.empty') }}</p>
@endif
</x-filament::section>
@endforeach
<x-filament::section><x-slot name="heading">{{ __('inspectra-ui.history') }}</x-slot><label>{{ __('inspectra-ui.select') }}<select wire:model.live="findingId" class="block rounded border w-full"><option value="">{{ __('inspectra-ui.choose') }}</option>
@foreach($report['rows'] as $r)
<option value="{{ $r['id'] }}">{{ $r['asset'] }} — {{ $r['question'] }} — {{ \App\Support\Ui\FindingLabels::state($r['status']) }}</option>
@endforeach
</select></label>
@foreach($history as $table=>$records)
<h3 class="font-bold mt-3">{{ $table }}</h3><pre class="whitespace-pre-wrap break-all text-xs">{{ json_encode($records, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
@endforeach
</x-filament::section>
<x-filament::section><x-slot name="heading">{{ __('inspectra-ui.report') }}</x-slot><div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr>
@foreach([__('findings.asset'),__('findings.area'),__('findings.question'),__('findings.severity'),__('findings.status'),__('findings.opened_utc'),'WO','PIC','SLA',__('findings.attempt'),__('findings.age')] as $h)
<th class="text-left p-2">{{ $h }}</th>
@endforeach
</tr></thead><tbody>
@foreach(array_slice($report['rows'],0,100) as $r)
<tr class="border-t">
@foreach(array_slice($r,1) as $v)
<td class="p-2">{{ $v }}</td>
@endforeach
</tr>
@endforeach
</tbody></table></div><p>{{ __('findings.first_100_rows_shown_csv_includes_all_filtered_rows_maximum_10_000') }}</p></x-filament::section>
</x-filament-panels::page>
