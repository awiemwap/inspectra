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
            <h2>{{ $asset['resultsEnabled'] ? __('core.public_qr_history_year') : __('core.public_qr_history') }}</h2>
            @if(!$asset['historyAvailable'])
                <p>{{ __('core.public_qr_history_unavailable') }}</p>
            @else
                @if($asset['resultsEnabled'])
                    <p class="qr-public-muted">{{ __('core.public_qr_period', ['from'=>\App\Support\Ui\LocaleFormat::timestamp($asset['from'],false),'through'=>\App\Support\Ui\LocaleFormat::timestamp($asset['through'],false)]) }}</p>
                @else
                    <p class="qr-public-muted">{{ __('core.public_qr_results_not_shared') }}</p>
                @endif
                @if(!$asset['history'])
                    <p>{{ $asset['resultsEnabled'] ? __('core.public_qr_year_empty') : __('core.public_qr_history_empty') }}</p>
                @else
                    <p class="qr-public-muted">{{ $asset['resultsEnabled'] ? __('core.public_qr_year_limit') : __('core.public_qr_history_limit') }}</p>
                    <ol class="qr-public-history">
                        @foreach($asset['history'] as $row)
                            <li>
                                <div class="qr-public-date">
                                    <strong><time datetime="{{ $row['date'] }}">{{ \App\Support\Ui\LocaleFormat::timestamp($row['date'],false) }}</time></strong>
                                    <span>{{ __('core.public_qr_reviewed_date', ['date'=>\App\Support\Ui\LocaleFormat::timestamp($row['reviewed'],false)]) }}</span>
                                    @if($asset['resultsEnabled'] && $row['pass'] !== null)
                                        <span>{{ __('core.public_qr_result_counts', ['pass'=>$row['pass'],'fail'=>$row['fail'],'na'=>$row['na']]) }}</span>
                                    @endif
                                </div>
                                @if($asset['resultsEnabled'])
                                    @php
                                    $resultLabel = match($row['result']) {
                                        'no_failed' => __('core.public_qr_result_no_failed'),
                                        'attention' => __('core.public_qr_result_attention'),
                                        'not_scored' => __('core.public_qr_result_not_scored'),
                                        default => __('core.public_qr_result_unavailable'),
                                    };
                                    @endphp
                                    <span class="qr-public-state qr-public-result-{{ $row['result'] }}">{{ __('core.public_qr_approved') }} · {{ $resultLabel }}</span>
                                @else
                                    <span class="qr-public-state">{{ __('core.public_qr_approved') }}</span>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
                @if($asset['resultsEnabled'] && ($asset['page']>1 || $asset['more']))
                    <nav class="qr-public-pagination" aria-label="{{ __('core.public_qr_history_year') }}">
                        @if($asset['page']>1)<a href="?lang={{ app()->getLocale() }}&amp;page={{ $asset['page']-1 }}">{{ __('core.public_qr_previous') }}</a>@endif
                        <span>{{ __('core.public_qr_page', ['page'=>$asset['page']]) }}</span>
                        @if($asset['more'])<a href="?lang={{ app()->getLocale() }}&amp;page={{ $asset['page']+1 }}">{{ __('core.public_qr_next') }}</a>@endif
                    </nav>
                @endif
                @if($asset['limited'])<p class="qr-public-muted">{{ __('core.public_qr_page_limit') }}</p>@endif
            @endif
            <p class="qr-public-note">{{ __('core.public_qr_disclaimer') }}</p>
        </section>
    @endif
</main>
</body>
</html>
