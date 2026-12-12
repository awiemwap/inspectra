@props(['label', 'value' => null])
<x-filament::section>
    <p class="inspectra-metric-label">{{ $label }}</p>
    <p class="inspectra-metric-value">{{ \App\Support\Ui\LocaleFormat::number($value) }}</p>
</x-filament::section>
