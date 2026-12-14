<x-filament-panels::page>
    <p>{{ __('inspectra-ui.billing_admin_help') }}</p>
    @if($errors->any())
        <ul role="alert" class="text-danger-600 text-sm">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    @endif
    <x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.billing_history') }}</x-slot>
        <div class="space-y-4">
            @forelse($invoices as $i)
                <div wire:key="platform-invoice-{{ $i->id }}" class="rounded-xl border border-gray-200 dark:border-gray-700 p-4 space-y-2">
                    <p class="font-semibold">{{ $i->plan_name }} — {{ \App\Services\Saas\BillingTerms::amount((int)$i->amount_minor,$i->currency) }} · {{ \App\Services\Saas\CommercialLabels::get('billing',$i->status) }}</p>
                    <p>{{ $i->tenant_name }}</p>
                    <p class="text-xs break-all">{{ $i->tenant_id }} / {{ $i->id }} · {{ $i->created_at }} UTC</p>
                    <p>{{ __('inspectra-ui.billing_minor') }}: {{ $i->amount_minor }} {{ $i->currency }}</p>
                    <p class="whitespace-pre-wrap">{{ $i->payee_snapshot }}</p>
                    @if($i->claimed_reference)<p>{{ __('inspectra-ui.billing_reference') }}: {{ $i->claimed_reference }}</p>@endif
                    @if($i->bank_reference)<p>{{ $i->bank_reference }} · {{ $i->verified_at }} UTC · #{{ $i->applied_revision }}</p>@endif
                    @if($i->proof_mime)
                        <form method="POST" action="{{ route('inspectra.billing.admin-proof',['invoice'=>$i->id]) }}">
                            @csrf <x-filament::button icon="heroicon-o-arrow-down-tray" type="submit" color="gray">{{ __('inspectra-ui.billing_download') }}</x-filament::button>
                        </form>
                    @endif
                    @if($i->status==='review')
                        <x-filament::button wire:click="selectInvoice('{{ $i->id }}',{{ (int)$i->revision }})">{{ __('inspectra-ui.billing_review') }}</x-filament::button>
                        @if($selected===$i->id)
                            <form wire:submit="approve" class="inspectra-action-form space-y-3">
                                <label class="block">{{ __('inspectra-ui.billing_actual_minor') }}
                                    <x-filament::input.wrapper prefix-icon="heroicon-o-banknotes"><x-filament::input wire:model="amount" inputmode="numeric" /></x-filament::input.wrapper>
                                </label>
                                <label class="block">{{ __('inspectra-ui.billing_currency') }}
                                    <x-filament::input.wrapper prefix-icon="heroicon-o-banknotes"><x-filament::input wire:model="currency" maxlength="3" /></x-filament::input.wrapper>
                                </label>
                                <label class="block">{{ __('inspectra-ui.billing_bank_reference') }}
                                    <x-filament::input.wrapper prefix-icon="heroicon-o-tag"><x-filament::input wire:model="reference" maxlength="80" /></x-filament::input.wrapper>
                                </label>
                                <label class="block">{{ __('inspectra-ui.saas_reason') }}
                                    <x-filament::input.wrapper prefix-icon="heroicon-o-chat-bubble-left-ellipsis"><x-filament::input wire:model="reason" maxlength="250" /></x-filament::input.wrapper>
                                </label>
                                <label class="flex gap-2 items-center"><input type="checkbox" wire:model="verified">{{ __('inspectra-ui.billing_reconciled') }}</label>
                                <x-filament::button icon="heroicon-o-check" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.billing_approve') }}</x-filament::button>
                                <x-filament::button type="button" color="danger" wire:click="reject" wire:loading.attr="disabled">{{ __('inspectra-ui.billing_reject') }}</x-filament::button>
                            </form>
                        @endif
                    @endif
                </div>
            @empty<p>{{ __('inspectra-ui.billing_empty') }}</p>
            @endforelse
        </div>
        <div class="flex gap-2 items-center mt-3">
            <x-filament::button color="gray" wire:click="move(-1)" :disabled="$invoicePage<=1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
            <span>{{ $invoicePage }}</span>
            <x-filament::button color="gray" wire:click="move(1)" :disabled="!$more">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
        </div>
    </x-filament::section>
</x-filament-panels::page>
