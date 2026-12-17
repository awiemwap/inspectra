<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>{{ $document['title'] }}</title>
<style>
*{box-sizing:border-box}body{font-family:Arial,sans-serif;margin:0;background:#eef2f7;color:#0f172a;font-size:13px}.paper{background:#fff;margin:20px auto;padding:28px;max-width:1240px;border:1px solid #d7dfeb}.toolbar{display:flex;justify-content:end;padding-bottom:14px}.toolbar button{background:#174785;color:#fff;border:0;padding:10px 20px;border-radius:8px;font-weight:bold;cursor:pointer}header{text-align:center;border-bottom:3px solid #17365d;padding:6px 4px 12px;margin-bottom:16px}h1{font-size:21px;line-height:1.3;margin:4px 0}header p{margin:4px 0}.summary{font-weight:bold}.note{font-size:11px;color:#475569;margin:8px 0 15px}section{margin:0 0 18px}.section-heading{background:#e8eff7;border:1px solid #64748b;padding:7px;font-weight:bold;overflow-wrap:anywhere;margin:0}table{width:100%;border-collapse:collapse;table-layout:fixed}th,td{border:1px solid #78899e;padding:5px 6px;vertical-align:top;overflow-wrap:anywhere;white-space:pre-wrap}th{background:#ffa64f;color:#1e293b;font-weight:bold;text-align:center}th:first-child{width:14%}th:last-child{width:27%}td:first-child{white-space:normal;font-weight:600}tbody tr:nth-child(even){background:#f8fafc}footer{font-size:10px;text-align:center;border-top:1px solid #94a3b8;padding-top:8px}.scroll{overflow-x:auto}
@page{size:A4 landscape;margin:10mm}@media print{*{print-color-adjust:exact;-webkit-print-color-adjust:exact}body{background:#fff;font-size:9pt}.paper{margin:0;padding:0;border:0;max-width:none}.toolbar{display:none}.scroll{overflow:visible}header{margin-bottom:10px}thead{display:table-header-group}tr{break-inside:avoid}.section-heading{break-after:avoid}section{break-inside:auto}footer{margin-top:10px}h1{font-size:16pt}}
</style>
</head>
<body><main class="paper">
<div class="toolbar"><button type="button" id="print-report">{{ __('asset-report.print') }}</button></div>
<header><h1>{{ $document['title'] }}</h1><p>{{ $document['company'] }}</p><p><em>{{ $document['period'] }}</em></p><p class="summary">{{ $document['summary'] }}</p></header>
<p class="note">{{ $document['disclaimer'] }}</p>
@forelse($document['sections'] as $section)
<section><h2 class="section-heading">{{ $section['heading'] }}</h2><div class="scroll"><table><thead><tr>@foreach($section['headers'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
<tbody>@forelse($section['rows'] as $row)<tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>@empty<tr><td colspan="{{ count($section['headers']) }}">{{ __('asset-report.empty') }}</td></tr>@endforelse</tbody></table></div></section>
@empty<p>{{ __('asset-report.empty') }}</p>@endforelse
<footer>INSPECTRA</footer>
</main><script nonce="{{ $nonce }}">document.getElementById('print-report').addEventListener('click',()=>window.print());</script></body></html>
