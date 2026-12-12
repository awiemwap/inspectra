<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ \App\Support\Ui\TranslationMonitor::translate('localization.qr_print_title') }}</title>
<style>
@page { size: {{ $singlePage ? $width.'mm '.$height.'mm' : 'A4' }}; margin: {{ $singlePage ? '0' : '8mm' }}; }
* { box-sizing:border-box; } body { margin:0; font-family:Arial,sans-serif; color:#111; background:white; }
.sheet { display:flex; flex-wrap:wrap; gap:2mm; align-content:flex-start; }
.label { width:{{ $width }}mm; height:{{ $height }}mm; border:.2mm solid #1e3a8a; padding:1mm; display:flex; flex-direction:column; align-items:center; justify-content:center; break-inside:avoid; page-break-inside:avoid; overflow:hidden; text-align:center; }
.brand { font-size:7pt; font-weight:bold; color:#1e3a8a; } .qr { width:{{ min($width-3,$height-10,45) }}mm; height:{{ min($width-3,$height-10,45) }}mm; display:block; flex-shrink:0; }
.code { font-size:{{ $width===30 ? 6 : 9 }}pt; font-weight:bold; max-width:100%; overflow-wrap:anywhere; } .detail { font-size:7pt; max-width:100%; overflow:hidden; white-space:nowrap; text-overflow:ellipsis; }
@media screen { body { padding:8mm; } .help { margin-bottom:5mm; } }
@media print { .help { display:none; } @if($singlePage) .sheet { display:block; } .label:not(:last-child) { break-after:page; page-break-after:always; } @endif }
</style></head><body><div class="help">{{ \App\Support\Ui\TranslationMonitor::translate('localization.qr_print_help') }}</div><main class="sheet">
@foreach($labels as $label)
<article class="label"><div class="brand">INSPECTRA</div><img class="qr" alt="{{ \App\Support\Ui\TranslationMonitor::translate('localization.asset_qr') }}" src="data:image/svg+xml;base64,{{ $label['qr'] }}"><div class="code">{{ $label['code'] }}</div>@if($width>30)<div class="detail">{{ $label['name'] }}</div><div class="detail">{{ $label['area'] }}</div>@endif</article>
@endforeach
</main></body></html>
