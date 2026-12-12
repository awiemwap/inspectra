<div hidden aria-hidden="true" class="inspectra-theme-marker {{ implode(' ', $classes) }}{{ !empty($presentation['tenant']) ? ' inspectra-tenant-marker' : '' }}" data-appearance="{{ $presentation['theme']['appearance'] ?? 'system' }}"></div>
@if(!empty($presentation['tenant']))
    @php($primary = $presentation['theme']['tokens']['primary'])
    @if(is_string($primary) && preg_match('/^#[0-9a-fA-F]{6}$/D', $primary))
        <style>body:has(.inspectra-theme-marker.inspectra-tenant-marker) { --inspectra-primary: {{ $primary }}; }</style>
    @endif
@endif
