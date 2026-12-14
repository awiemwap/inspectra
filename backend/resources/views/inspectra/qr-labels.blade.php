<!doctype html>
<html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('localization.qr_print_title') }}</title>
<style>
@page { size: {{ $singlePage ? $width.'mm '.$height.'mm' : 'A4' }}; margin: {{ $singlePage ? '0' : '8mm' }}; }
* {box-sizing:border-box} body {margin:0;font-family:Arial,sans-serif;color:#0f172a;background:#fff}
.sheet {display:flex;flex-wrap:wrap;gap:2mm;align-content:flex-start}
.label {width:{{ $width }}mm;height:{{ $height }}mm;border:.2mm solid #334155;border-radius:1.2mm;padding:{{ $width===30 ? '.7' : '1.3' }}mm;display:flex;flex-direction:column;align-items:center;text-align:center;break-inside:avoid;page-break-inside:avoid;overflow:hidden;background:#fff}
.brand {height:{{ $width===30 ? '2.6' : ($width===40 ? '5' : '8') }}mm;width:100%;display:flex;align-items:center;justify-content:center;gap:1mm;border-bottom:.15mm solid #cbd5e1;flex-shrink:0;overflow:hidden}
.logo {max-width:{{ $width===30 ? '7' : '13' }}mm;max-height:100%;object-fit:contain}
.company {font-size:{{ $width===30 ? '4.8' : ($width===40 ? '6.5' : '9') }}pt;font-weight:700;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;min-width:0}
.qr {width:{{ $width===30 ? 20 : ($width===40 ? 28 : ($width===50 ? 38 : 52)) }}mm;height:{{ $width===30 ? 20 : ($width===40 ? 28 : ($width===50 ? 38 : 52)) }}mm;display:block;flex-shrink:0;background:#fff;margin:{{ $width===30 ? '.2' : '.5' }}mm auto}
.code {font-size:{{ $width===30 ? '5.5' : ($width===40 ? '7.5' : '11') }}pt;font-weight:bold;max-width:100%;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;line-height:1.12}
.name {font-size:{{ $width===30 ? '4.8' : ($width===40 ? '6.5' : '9') }}pt;font-weight:600;line-height:1.12;max-width:100%;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.location {width:100%;font-size:{{ $width===30 ? '4.4' : ($width===40 ? '5.8' : '7.2') }}pt;line-height:1.15;margin-top:{{ $width===30 ? '0' : '.35' }}mm}
.location div {overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.foot {font-size:{{ $width===40 ? '4.5' : '6' }}pt;color:#475569;line-height:1;letter-spacing:.06em;margin-top:auto;padding-top:.4mm}
@media screen {body{padding:8mm}.help{margin-bottom:5mm;color:#475569;font-size:13px}}
@media print {.help{display:none}@if($singlePage) .sheet{display:block}.label:not(:last-child){break-after:page;page-break-after:always}@endif}
</style></head><body><div class="help">{{ __('localization.qr_print_help') }}<br>{{ __('core.public_qr_print_size_help') }}</div><main class="sheet">
@foreach($labels as $label)
<article class="label">
    <div class="brand">@if($label['logo'])<img class="logo" alt="{{ $label['company'] }}" src="data:image/png;base64,{{ $label['logo'] }}">@endif<span class="company">{{ $label['company'] }}</span></div>
    <img class="qr" alt="{{ __('localization.asset_qr') }}" src="data:image/svg+xml;base64,{{ $label['qr'] }}">
    <div class="code">{{ $label['code'] }}</div>
    <div class="name">{{ $label['name'] }}</div>
    <div class="location">
        @if($width===30)
            <div>{{ $label['site'] }} · {{ $label['floor'] }}</div>
        @elseif($width===40)
            <div>{{ $label['site'] }}</div><div>{{ $label['floor'] }}</div>
        @else
            <div>{{ __('core.public_qr_branch') }}: {{ $label['site'] ?: '—' }}</div>
            <div>{{ __('core.floor') }}: {{ $label['floor'] ?: '—' }}</div>
            <div>{{ $label['building'] }} · {{ $label['area'] }}</div>
        @endif
    </div>
    @if($width>=40)<div class="foot">INSPECTRA</div>@endif
</article>
@endforeach
</main></body></html>
