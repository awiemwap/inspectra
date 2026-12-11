<x-filament-panels::page>
<form wire:submit="applyFilters" class="inspectra-filter-bar">
<label>From (UTC)<input type="date" wire:model="from" required class="block rounded border" /></label><label>To (UTC)<input type="date" wire:model="to" required class="block rounded border" /></label><label>Area<select wire:model="area" class="block rounded border"><option value="">All areas</option>
@foreach($areas as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></label><x-filament::button type="submit">Apply filters</x-filament::button><x-filament::button type="button" wire:click="export">Export CSV</x-filament::button>
</form>
<p>Opened-date cohort, current status as of now (UTC). SLA compliance excludes unfinished items and counts recorded breaches as late.</p>
<div class="inspectra-ui inspectra-metric-grid">
@foreach(['total'=>'Total','open'=>'Open','closed'=>'Closed','overdue'=>'Overdue','closure'=>'Closure %','compliance'=>'SLA compliance %','average'=>'Mean remediation hours','rework'=>'Rework %','firstPass'=>'First-pass %'] as $key=>$label)
<x-inspectra.metric :label="$label" :value="($report[$key] ?? null)" />
@endforeach
</div>
@foreach(['severity'=>'Severity','aging'=>'Open aging (days)','trend'=>'Opened month / currently closed','pic'=>'PIC ID performance','repeat'=>'Recurring asset / question / reason'] as $key=>$label)
<x-filament::section><x-slot name="heading">{{ $label }}</x-slot>
@if(count($report[$key]) > 0)
@foreach($report[$key] as $k=>$v)
<div class="py-1">{{ $k }}: {{ is_array($v)?implode(' / ', $v):$v }}</div>
@endforeach
@else
<p>No data</p>
@endif
</x-filament::section>
@endforeach
<x-filament::section><x-slot name="heading">Finding history</x-slot><label>Select finding<select wire:model.live="findingId" class="block rounded border w-full"><option value="">Choose finding</option>
@foreach($report['rows'] as $r)
<option value="{{ $r['id'] }}">{{ $r['asset'] }} — {{ $r['question'] }} — {{ $r['status'] }}</option>
@endforeach
</select></label>
@foreach($history as $table=>$records)
<h3 class="font-bold mt-3">{{ $table }}</h3><pre class="whitespace-pre-wrap break-all text-xs">{{ json_encode($records, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
@endforeach
</x-filament::section>
<x-filament::section><x-slot name="heading">Finding report</x-slot><div class="overflow-x-auto"><table class="w-full text-sm"><thead><tr>
@foreach(['Asset','Area','Question','Severity','Status','Opened UTC','WO','PIC','SLA','Attempt','Age'] as $h)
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
</tbody></table></div><p>First 100 rows shown; CSV includes all filtered rows (maximum 10,000).</p></x-filament::section>
</x-filament-panels::page>
