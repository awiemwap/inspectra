<x-filament-panels::page>
    <p class="text-sm">{{ __('inspectra-ui.billing_help') }}</p>
    @if($errors->any())
        <ul role="alert" class="text-danger-600 text-sm">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    @if($sub)
        <x-filament::section icon="heroicon-o-credit-card" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.billing_current') }}</x-slot>
            <p>{{ \App\Services\Saas\CommercialLabels::get('source',$sub->source) }} · #{{ $sub->plan_version_id }}</p>
            <p>{{ $sub->starts_at }} → {{ $sub->ends_at }} UTC</p>
        </x-filament::section>
    @endif
    @if(!$enabled)
        <p>{{ __('inspectra-ui.billing_disabled') }}</p>
    @elseif(!$eligible)
        <p>{{ __('inspectra-ui.billing_unavailable') }}</p>
    @else
        <x-filament::section icon="heroicon-o-plus-circle" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.billing_create') }}</x-slot>
            <p class="text-sm">{{ __('inspectra-ui.billing_terms') }}</p>
            @if(count($plans))
                <form wire:submit="createInvoice" class="inspectra-action-form space-y-3">
                    <label class="block font-medium">{{ __('inspectra-ui.billing_plan') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-tag">
                            <x-filament::input.select wire:model="versionId">
                                <option value="">{{ __('inspectra-ui.billing_select') }}</option>
                                @foreach($plans as $v)
                                    <option value="{{ $v['id'] }}">{{ $v['settings']['name'] }} (v{{ $v['version_number'] }}) — {{ \App\Services\Saas\BillingTerms::amount($v['settings']['price_minor'],$v['settings']['currency']) }} / {{ \App\Services\Saas\CommercialLabels::get('interval',$v['settings']['billing_interval']) }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </label>
                    <label class="flex items-center gap-2"><input type="checkbox" wire:model="confirmed"> {{ __('inspectra-ui.billing_confirm') }}</label>
                    <x-filament::button icon="heroicon-o-plus-circle" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.billing_create') }}</x-filament::button>
                    <x-filament::button type="button" color="gray" wire:click="resetOrder">{{ __('inspectra-ui.billing_new_order') }}</x-filament::button>
                </form>
            @else
                <p>{{ __('inspectra-ui.billing_no_plans') }}</p>
            @endif
        </x-filament::section>
    @endif
    <x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.billing_history') }}</x-slot>
        <div class="space-y-4">
            @forelse($invoices as $i)
                <div wire:key="tenant-invoice-{{ $i->id }}" class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 space-y-2">
                    <p class="font-semibold">{{ $i->plan_name }} — {{ \App\Services\Saas\BillingTerms::amount((int)$i->amount_minor,$i->currency) }} · {{ \App\Services\Saas\CommercialLabels::get('billing',$i->status) }}</p>
                    <p class="text-xs break-all">{{ $i->id }} · {{ $i->created_at }} UTC</p>
                    <p class="text-sm">{{ __('inspectra-ui.billing_expiry') }}: {{ $i->expires_at }} UTC</p>
                    <p class="text-sm whitespace-pre-wrap">{{ $i->payee_snapshot }}</p>
                    @if($i->claimed_reference)<p>{{ __('inspectra-ui.billing_reference') }}: {{ $i->claimed_reference }}</p>@endif
                    @if(isset($rejections[$i->id]))<p>{{ __('inspectra-ui.saas_reason') }}: {{ $rejections[$i->id] }}</p>@endif
                    @if($i->status==='pending' && $eligible)
                        @if($i->expires_at>\App\Services\Saas\CommercialRules::now())
                            <form method="POST" action="{{ route('inspectra.billing.submit',['tenant'=>$tenant,'invoice'=>$i->id]) }}" enctype="multipart/form-data" class="space-y-2">
                                @csrf
                                <input type="hidden" name="revision" value="{{ $i->revision }}">
                                <label class="block">{{ __('inspectra-ui.billing_reference') }}
                                    <x-filament::input.wrapper prefix-icon="heroicon-o-tag"><x-filament::input name="reference" maxlength="80" required /></x-filament::input.wrapper>
                                </label>
                                <label class="block">{{ __('inspectra-ui.billing_proof_upload') }}
                                    <input class="block text-sm" type="file" name="proof" accept="image/png,image/jpeg">
                                </label>
                                <x-filament::button icon="heroicon-o-arrow-up-tray" type="submit">{{ __('inspectra-ui.billing_submit') }}</x-filament::button>
                            </form>
                        @else
                            <p>{{ __('inspectra-ui.billing_expired') }}</p>
                        @endif
                        <form method="POST" action="{{ route('inspectra.billing.cancel',['tenant'=>$tenant,'invoice'=>$i->id]) }}">
                            @csrf <input type="hidden" name="revision" value="{{ $i->revision }}">
                            <x-filament::button icon="heroicon-o-x-mark" type="submit" color="danger">{{ __('inspectra-ui.billing_cancel') }}</x-filament::button>
                        </form>
                    @endif
                    @if($i->proof_mime)
                        <form method="POST" action="{{ route('inspectra.billing.proof',['tenant'=>$tenant,'invoice'=>$i->id]) }}">
                            @csrf <x-filament::button icon="heroicon-o-arrow-down-tray" type="submit" color="gray">{{ __('inspectra-ui.billing_download') }}</x-filament::button>
                        </form>
                    @endif
                </div>
            @empty
                <p>{{ __('inspectra-ui.billing_empty') }}</p>
            @endforelse
        </div>
        <div class="flex gap-2 items-center mt-3">
            <x-filament::button color="gray" wire:click="move(-1)" :disabled="$invoicePage<=1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
            <span>{{ $invoicePage }}</span>
            <x-filament::button color="gray" wire:click="move(1)" :disabled="!$more">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
