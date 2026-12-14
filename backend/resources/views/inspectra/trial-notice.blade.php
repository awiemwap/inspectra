<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ __('inspectra-ui.saas_verify_title') }}</title><link rel="stylesheet" href="{{ asset('inspectra/public-ui.css') }}">
</head><body class="inspectra-public">
<main class="inspectra-public-main">
<p class="inspectra-public-brand">INSPECTRA</p>
<h1>{{ __('inspectra-ui.saas_verify_title') }}</h1><p>{{ __('inspectra-ui.saas_verify_notice') }}</p>
@if(session('sent'))<p class="inspectra-public-success">{{ __('inspectra-ui.saas_verify_sent') }}</p>@endif
@if($errors->any())<ul class="inspectra-public-errors">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="post" action="{{ route('inspectra.trial.resend') }}">@csrf<p><label>{{ __('inspectra-ui.saas_register_email') }}<br><input name="email" type="email" value="{{ old('email',session('trial_email')) }}" required></label></p><p><label>{{ __('inspectra-ui.saas_register_password') }}<br><input name="password" type="password" required></label></p><button type="submit">{{ __('inspectra-ui.saas_verify_send') }}</button></form></main>
</body></html>
