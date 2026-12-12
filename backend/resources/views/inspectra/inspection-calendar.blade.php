<x-filament-panels::page>
 <label>{{ \App\Support\Ui\TranslationMonitor::translate('inspection-management.month_utc') }} <input type="month" wire:model.live="month" class="rounded border p-2"></label>
 <p>{{ \App\Support\Ui\LocaleFormat::date($start) }}</p>
 <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px">
 @foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $label)<div>{{ __('inspection-management.'.strtolower($label)) }}</div>@endforeach
 @for($i=1;$i<$start->dayOfWeekIso;$i++)<div></div>@endfor
 @for($i=1;$i<=$start->daysInMonth;$i++)
 <div style="border:1px solid #888;border-radius:6px;padding:8px;min-height:65px"><strong>{{ $i }}</strong><div>{{ $days[$start->day($i)->format('Y-m-d')] ?? 0 }} {{ \App\Support\Ui\TranslationMonitor::translate('inspection-management.tasks') }}</div></div>
 @endfor
 </div>
</x-filament-panels::page>
