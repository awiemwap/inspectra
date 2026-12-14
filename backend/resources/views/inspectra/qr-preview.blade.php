<div class="inspectra-qr-preview">
    <div class="inspectra-qr-card">
        <div class="inspectra-qr-brand">
            @if($label['logo'])<img class="inspectra-qr-logo" alt="{{ $label['company'] }}" src="data:image/png;base64,{{ $label['logo'] }}">@endif
            <span>{{ $label['company'] }}</span>
        </div>
        <div class="inspectra-qr-image"><img alt="{{ __('localization.asset_qr') }}" width="400" height="400" src="data:image/svg+xml;base64,{{ $label['qr'] }}"></div>
        <div class="inspectra-qr-code">{{ $label['code'] }}</div>
        <div class="inspectra-qr-name">{{ $label['name'] }}</div>
        <div class="inspectra-qr-facts">
            <div><span>{{ __('core.public_qr_branch') }}</span><strong>{{ $label['site'] ?: '—' }}</strong></div>
            <div><span>{{ __('core.floor') }}</span><strong>{{ $label['floor'] ?: '—' }}</strong></div>
            <div><span>{{ __('core.building') }}</span><strong>{{ $label['building'] ?: '—' }}</strong></div>
        </div>
        <p class="inspectra-qr-foot">INSPECTRA</p>
    </div>
    <p class="inspectra-qr-state">
        @if(!$label['url'])
            {{ __('core.public_qr_url_invalid') }}
        @elseif($label['public_enabled'])
            {{ __('core.public_qr_status_on') }}
        @else
            {{ __('core.public_qr_status_off') }}
        @endif
    </p>
    @if($label['public_enabled'] && $label['url'])
        <a class="inspectra-qr-link" href="{{ $label['url'] }}" target="_blank" rel="noopener noreferrer">{{ __('core.public_qr_open') }}</a>
    @endif
</div>
