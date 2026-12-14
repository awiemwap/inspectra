<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>INSPECTRA — {{ __('inspectra-ui.saas_register') }}</title></head><body style="font-family:system-ui;max-width:34rem;margin:3rem auto;padding:1rem"><h1>{{ __('inspectra-ui.saas_register') }}</h1><p>{{ $plan }} — {{ __('inspectra-ui.saas_trial_days',['days'=>$days]) }}</p>
@if($errors->any())<ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
<form method="post" action="{{ route('inspectra.trial.register') }}">@csrf
@foreach(['name'=>__('inspectra-ui.saas_register_name'),'company'=>__('inspectra-ui.saas_register_company'),'email'=>__('inspectra-ui.saas_register_email'),'password'=>__('inspectra-ui.saas_register_password'),'password_confirmation'=>__('inspectra-ui.saas_register_password_confirmation')] as $field=>$label)
<p><label>{{ $label }}<br><input style="width:100%;padding:.5rem" name="{{ $field }}" type="{{ str_starts_with($field,'password')?'password':($field==='email'?'email':'text') }}" value="{{ str_starts_with($field,'password')?'':old($field) }}" required></label></p>
@endforeach
<button type="submit">{{ __('inspectra-ui.saas_register') }}</button></form><p><a href="{{ url('/app/login') }}">{{ __('inspectra-ui.saas_login') }}</a></p></body></html>
