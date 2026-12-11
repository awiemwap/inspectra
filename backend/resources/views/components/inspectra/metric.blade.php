@props(['label', 'value' => null])
<x-filament::section>
    <p class="inspectra-metric-label">{{ $label }}</p>
    <p class="inspectra-metric-value">{{ $value ?? '—' }}</p>
</x-filament::section>
