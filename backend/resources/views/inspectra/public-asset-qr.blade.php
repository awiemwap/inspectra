<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="referrer" content="no-referrer">
    <title>{{ __('core.public_qr_title') }} — INSPECTRA</title>
    <link rel="stylesheet" href="{{ asset('inspectra/asset-qr-public.css') }}">
</head>
<body>
<main class="qr-public-shell">
    <header class="qr-public-top">
        <span class="qr-public-brand">INSPECTRA</span>
        <nav aria-label="{{ __('core.public_qr_language') }}"><a href="?lang=id" lang="id">Bahasa Indonesia</a><a href="?lang=en" lang="en">English</a></nav>
    </header>
    @if($asset === null)
        <section class="qr-public-card">
            <h1>{{ __('core.public_qr_unavailable') }}</h1>
            <p>{{ __('core.public_qr_unavailable_help') }}</p>
        </section>
    @else
        <section class="qr-public-card">
            <p class="qr-public-kicker">{{ $asset['company'] }}</p>
            <h1>{{ $asset['name'] }}</h1>
            <p class="qr-public-code">{{ $asset['code'] }}</p>
            <dl class="qr-public-details">
                <div><dt>{{ __('core.asset_type') }}</dt><dd>{{ $asset['type'] }}</dd></div>
                <div><dt>{{ __('core.public_qr_company') }}</dt><dd>{{ $asset['company'] }}</dd></div>
            </dl>
        </section>
        <section class="qr-public-card">
            <h2>{{ __('core.public_qr_history') }}</h2>
            @if(!$asset['historyAvailable'])
                <p>{{ __('core.public_qr_history_unavailable') }}</p>
            @elseif(!$asset['history'])
                <p>{{ __('core.public_qr_history_empty') }}</p>
            @else
                <p class="qr-public-muted">{{ __('core.public_qr_history_limit') }}</p>
                <ol class="qr-public-history">
                    @foreach($asset['history'] as $row)
                        <li>
                            <div><strong>{{ $row['date'] }}</strong><span>{{ __('core.public_qr_reviewed_date', ['date'=>$row['reviewed']]) }}</span></div>
                            <span class="qr-public-state">{{ __('core.public_qr_approved') }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
            <p class="qr-public-note">{{ __('core.public_qr_disclaimer') }}</p>
        </section>
    @endif
</main>
</body>
</html>
