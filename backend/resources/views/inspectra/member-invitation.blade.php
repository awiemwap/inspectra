<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>INSPECTRA — {{ __('inspectra-ui.invite_title') }}</title>
<link rel="stylesheet" href="{{ asset('inspectra/public-ui.css') }}">
</head>
<body class="inspectra-public">
<main class="inspectra-public-main">
<p class="inspectra-public-brand">INSPECTRA</p>

    <h1>{{ __('inspectra-ui.invite_title') }}</h1>
    <p>{{ __('inspectra-ui.invite_instructions') }}</p>
    @if($error)<p role="alert">{{ __('inspectra-ui.invite_accept_failed') }}</p>@endif
    <form method="post" action="{{ route('inspectra.invitation.accept',[],false) }}">
        @csrf
        <input type="hidden" name="token" id="invite-token" value="{{ $token }}">
        <p><label>{{ __('inspectra-ui.members_name') }}<br><input name="name" autocomplete="name" maxlength="120"></label></p>
        <p><label>{{ __('inspectra-ui.saas_register_password') }}<br><input name="password" type="password" autocomplete="current-password" required maxlength="72"></label></p>
        <p><label>{{ __('inspectra-ui.saas_register_password_confirmation') }}<br><input name="password_confirmation" type="password" autocomplete="new-password" maxlength="72"></label></p>
        <button id="invite-submit" type="submit" disabled>{{ __('inspectra-ui.invite_accept') }}</button>
    </form>
    <p id="invite-missing" hidden>{{ __('inspectra-ui.invite_link_missing') }}</p>
    <noscript><p>{{ __('inspectra-ui.invite_javascript') }}</p></noscript>
    <script>
        (() => {
            const input = document.getElementById('invite-token');
            const token = location.hash.slice(1);
            if (/^[a-f0-9]{64}$/.test(token)) {
                input.value = token;
                history.replaceState(null, '', location.pathname + location.search);
            }
            const valid = /^[a-f0-9]{64}$/.test(input.value);
            document.getElementById('invite-submit').disabled = !valid;
            document.getElementById('invite-missing').hidden = valid;
        })();
    </script>
</main>
</body>
</html>
