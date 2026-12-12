@props(['label', 'value' => null, 'percentage' => false])
<x-filament::section>
    <p class="inspectra-metric-label">{{ $label }}</p>
    <p class="inspectra-metric-value">{{ $percentage ? \App\Support\Ui\LocaleFormat::percent($value) : \App\Support\Ui\LocaleFormat::number($value) }}</p>
</x-filament::section>
