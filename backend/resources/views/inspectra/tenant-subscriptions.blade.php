<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('inspectra-ui.saas_sub_help') }}</p>
    @if($errors->any())
        <ul role="alert" class="text-sm text-danger-600">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    @endif
    <x-filament::section icon="heroicon-o-cube" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.saas_sub_inventory') }}</x-slot>
        <form wire:submit="applySearch" class="flex flex-wrap items-end gap-3">
            <label>{{ __('inspectra-ui.saas_search') }}
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input wire:model="search" maxlength="80" /></x-filament::input.wrapper>
            </label>
            <label class="flex items-center gap-2"><input type="checkbox" wire:model="unmapped" />{{ __('inspectra-ui.saas_sub_unmapped_only') }}</label>
            <x-filament::button icon="heroicon-o-magnifying-glass" type="submit" color="gray">{{ __('inspectra-ui.saas_search') }}</x-filament::button>
        </form>
        <div class="mt-4 space-y-2">
            @forelse(array_slice($tenants, 0, 25) as $tenant)
                <div wire:key="saas-tenant-{{ $tenant->id }}" class="flex flex-wrap items-center gap-2">
                    <x-filament::button wire:click="selectTenant('{{ $tenant->id }}')" :color="$selected === $tenant->id ? 'primary' : 'gray'">{{ $tenant->name }} ({{ $tenant->slug }})</x-filament::button>
                    <span class="text-xs">{{ \App\Services\Saas\CommercialLabels::get('state', $tenant->status) }} · {{ $tenant->plan_version_id === null ? __('inspectra-ui.saas_sub_state_unmapped') : trim(($tenant->plan_name ?? '').' #'.$tenant->plan_version_id) }}</span>
                </div>
            @empty
                <p>{{ __('inspectra-ui.saas_sub_empty') }}</p>
            @endforelse
        </div>
        <div class="mt-3 flex items-center gap-2">
            <x-filament::button color="gray" wire:click="move('tenants', -1)" :disabled="$tenantPage <= 1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
            <span>{{ $tenantPage }}</span>
            <x-filament::button color="gray" wire:click="move('tenants', 1)" :disabled="count($tenants) <= 25">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
        </div>
    </x-filament::section>
    @if($detail !== null)
        @php($sub = $detail['subscription'])
        @php($policy = $detail['policy'])
        <x-filament::section icon="heroicon-o-clipboard-document-list" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ $detail['tenant']->name }}</x-slot>
            <p class="text-xs break-all">{{ $detail['tenant']->id }}</p>
            <p class="font-semibold">{{ __('inspectra-ui.saas_sub_effective') }}: {{ \App\Services\Saas\CommercialLabels::get('state', $policy['state']) }}</p>
            @if($sub)
                <p class="text-sm">{{ \App\Services\Saas\CommercialLabels::get('source', $sub['source']) }} · {{ $detail['policy']['version']['settings']['name'] ?? '' }} #{{ $sub['plan_version_id'] }} · {{ __('inspectra-ui.saas_sub_revision') }} {{ $sub['revision'] }}</p>
                <p class="text-sm">{{ $sub['starts_at'] }} → {{ $sub['ends_at'] }} → {{ $sub['grace_ends_at'] }} UTC</p>
                @if($revision !== $sub['revision'])
                    <p class="text-danger-600">{{ __('inspectra-ui.saas_conflict') }}</p>
                    <x-filament::button wire:click="selectTenant('{{ $selected }}')" color="gray">{{ __('inspectra-ui.saas_sub_reload') }}</x-filament::button>
                @endif
            @endif
            <label class="block mt-4">{{ __('inspectra-ui.saas_reason') }} ({{ __('inspectra-ui.saas_sub_all_actions') }})
                <x-filament::input.wrapper prefix-icon="heroicon-o-chat-bubble-left-ellipsis"><x-filament::input wire:model="reason" maxlength="250" /></x-filament::input.wrapper>
            </label>
            @if(!$sub || in_array($sub['state'], ['active','trial'], true))
                <h3 class="mt-3 font-semibold">{{ __('inspectra-ui.saas_sub_versions') }}</h3>
                <div class="space-y-1 text-sm">
                    @forelse(array_slice($versions, 0, 25) as $v)
                        <p wire:key="saas-sub-version-{{ $v->id }}">#{{ $v->id }} — {{ $v->name }} (v{{ $v->version_number }}, {{ \App\Services\Saas\CommercialLabels::get('interval', $v->billing_interval) }})</p>
                    @empty <p>{{ __('inspectra-ui.saas_no_plans') }}</p>
                    @endforelse
                </div>
                <div class="flex items-center gap-2 my-2">
                    <x-filament::button color="gray" wire:click="move('versions', -1)" :disabled="$versionPage <= 1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
                    <span>{{ $versionPage }}</span>
                    <x-filament::button color="gray" wire:click="move('versions', 1)" :disabled="count($versions) <= 25">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label>{{ __('inspectra-ui.saas_sub_version_id') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-tag"><x-filament::input wire:model="versionId" inputmode="numeric" /></x-filament::input.wrapper>
                    </label>
                    @if(!$sub)
                        <label>{{ __('inspectra-ui.saas_sub_start') }}
                            <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input wire:model="startsAt" placeholder="{{ __('inspectra-ui.saas_sub_date_format') }}" maxlength="19" /></x-filament::input.wrapper>
                        </label>
                    @endif
                    <label>{{ __('inspectra-ui.saas_sub_end') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input wire:model="endsAt" placeholder="{{ __('inspectra-ui.saas_sub_date_format') }}" maxlength="19" /></x-filament::input.wrapper>
                    </label>
                    <label>{{ __('inspectra-ui.saas_sub_grace') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input wire:model="graceEndsAt" placeholder="{{ __('inspectra-ui.saas_sub_date_format') }}" maxlength="19" /></x-filament::input.wrapper>
                    </label>
                </div>
            @endif
            <div class="mt-4 flex flex-wrap gap-2">
                @if(!$sub)
                    <x-filament::button wire:click="dryRun" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_sub_dry_run') }}</x-filament::button>
                @elseif(in_array($sub['state'], ['active','trial'], true))
                    @if($sub['source'] !== 'manual_payment')
                    <x-filament::button wire:click="change('extend')" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_extend') }}</x-filament::button>
                    <x-filament::button wire:click="change('switch')" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_switch') }}</x-filament::button>
                    @endif
                    <x-filament::button color="danger" wire:click="change('suspend')" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_suspend') }}</x-filament::button>
                @elseif($sub['state'] === 'suspended')
                    <x-filament::button wire:click="change('resume')" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_resume') }}</x-filament::button>
                @endif
                @if($sub && ($sub['state'] === 'suspended' || $policy['state'] === 'read_only'))
                    <x-filament::button color="danger" wire:click="change('archive')" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_archive') }}</x-filament::button>
                @endif
            </div>
            @if(!$sub && $preview)
                <div class="mt-4 rounded-lg border border-gray-300 dark:border-gray-700 p-3 space-y-2">
                    <p class="font-semibold">{{ __('inspectra-ui.saas_sub_dry_run') }}: {{ $preview['name'] }} v{{ $preview['version_number'] }}</p>
                    <p>{{ $preview['assignment']['starts_at'] }} → {{ $preview['assignment']['ends_at'] }} → {{ $preview['assignment']['grace_ends_at'] }} UTC</p>
                    <p>{{ \App\Services\Saas\CommercialLabels::get('state', $preview['effective_state']) }} · {{ \App\Services\Saas\CommercialLabels::get('source', $preview['assignment']['source']) }}</p>
                    <x-filament::button wire:click="confirmAssignment" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_sub_assign') }}</x-filament::button>
                </div>
            @endif
        </x-filament::section>
        @if($sub)
            <x-filament::section icon="heroicon-o-shield-check" icon-color="primary" icon-size="md">
                <x-slot name="heading">{{ __('inspectra-ui.saas_sub_policy') }}</x-slot>
                <div class="flex flex-wrap gap-4 text-sm">
                    @foreach(['read','write','export','manage_billing'] as $op)
                        <span>{{ \App\Services\Saas\CommercialLabels::get('op', $op) }}: {{ $policy['can_'.$op] ? __('inspectra-ui.saas_sub_yes') : __('inspectra-ui.saas_sub_no') }}</span>
                    @endforeach
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-4 text-sm">
                    @foreach($features as $key => $definition)
                        <p>{{ __($definition['label']) }}: {{ $policy['features'][$key] ? __('inspectra-ui.saas_sub_yes') : __('inspectra-ui.saas_sub_no') }}</p>
                    @endforeach
                    @foreach($quotas as $key => $label)
                        <p>{{ __($label) }}: {{ $policy['quotas'][$key]['mode'] === 'unlimited' ? __('inspectra-ui.saas_unlimited') : $policy['quotas'][$key]['limit'] }}</p>
                    @endforeach
                </div>
            </x-filament::section>
            <x-filament::section icon="heroicon-o-shield-check" icon-color="primary" icon-size="md">
                <x-slot name="heading">{{ __('inspectra-ui.saas_sub_grants') }}</x-slot>
                <p class="text-sm">{{ __('inspectra-ui.saas_sub_grant_help') }}</p>
                @if(in_array($sub['state'], ['active','trial'], true))
                    <form wire:submit="addGrant" class="inspectra-action-form mt-3 space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <label>{{ __('inspectra-ui.saas_sub_kind') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-adjustments-horizontal"><x-filament::input.select wire:model="grantKind">
                                    @foreach($kinds as $kind)<option value="{{ $kind }}">{{ \App\Services\Saas\CommercialLabels::get('kind', $kind) }}</option>@endforeach
                                </x-filament::input.select></x-filament::input.wrapper>
                            </label>
                            <label>{{ __('inspectra-ui.saas_sub_registry_key') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-tag"><x-filament::input.select wire:model="grantKey">
                                    <option value="">—</option>
                                    @foreach($features as $key => $definition)<option value="{{ $key }}">{{ __($definition['label']) }} ({{ $key }})</option>@endforeach
                                    @foreach($quotas as $key => $label)<option value="{{ $key }}">{{ __($label) }} ({{ $key }})</option>@endforeach
                                </x-filament::input.select></x-filament::input.wrapper>
                            </label>
                            <label>{{ __('inspectra-ui.saas_sub_mode') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-adjustments-horizontal"><x-filament::input.select wire:model="grantMode">
                                    <option value="">—</option>
                                    @foreach(['allow','deny','enable','limited','unlimited','increase'] as $mode)<option value="{{ $mode }}">{{ \App\Services\Saas\CommercialLabels::get('mode', $mode) }}</option>@endforeach
                                </x-filament::input.select></x-filament::input.wrapper>
                            </label>
                            <label>{{ __('inspectra-ui.saas_sub_amount') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-banknotes"><x-filament::input wire:model="grantAmount" inputmode="numeric" /></x-filament::input.wrapper>
                            </label>
                            <label>{{ __('inspectra-ui.saas_sub_start') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input wire:model="grantStartsAt" placeholder="{{ __('inspectra-ui.saas_sub_date_format') }}" maxlength="19" /></x-filament::input.wrapper>
                            </label>
                            <label>{{ __('inspectra-ui.saas_sub_end') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input wire:model="grantEndsAt" placeholder="{{ __('inspectra-ui.saas_sub_date_format') }}" maxlength="19" /></x-filament::input.wrapper>
                            </label>
                        </div>
                        <x-filament::button icon="heroicon-o-plus-circle" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_sub_add_grant') }}</x-filament::button>
                    </form>
                @endif
                <div class="mt-4 space-y-3">
                    @forelse(array_slice($detail['grants'],0,25) as $g)
                        <div wire:key="saas-grant-{{ $g->id }}" class="flex flex-wrap items-center gap-2 text-sm">
                            <span>#{{ $g->id }} · {{ \App\Services\Saas\CommercialLabels::get('kind', $g->kind) }} · {{ $g->registry_key }} · {{ \App\Services\Saas\CommercialLabels::get('mode', $g->mode) }} {{ $g->amount }} · {{ $g->starts_at }} → {{ $g->ends_at }} UTC</span>
                            @if($g->revoked_at === null)
                                <x-filament::button size="sm" color="danger" wire:click="revoke({{ (int)$g->id }})" wire:confirm="{{ __('inspectra-ui.saas_sub_confirm_change') }}">{{ __('inspectra-ui.saas_sub_revoke') }}</x-filament::button>
                            @else <span>{{ __('inspectra-ui.saas_sub_revoked') }}: {{ $g->revoked_at }} UTC</span>
                            @endif
                        </div>
                    @empty <p>{{ __('inspectra-ui.saas_sub_empty') }}</p>
                    @endforelse
                </div>
                <div class="mt-3 flex items-center gap-2">
                    <x-filament::button color="gray" wire:click="move('grants', -1)" :disabled="$grantPage <= 1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
                    <span>{{ $grantPage }}</span>
                    <x-filament::button color="gray" wire:click="move('grants', 1)" :disabled="count($detail['grants']) <= 25">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
                </div>
            </x-filament::section>
            <x-filament::section icon="heroicon-o-clock" icon-color="primary" icon-size="md">
                <x-slot name="heading">{{ __('inspectra-ui.saas_sub_history') }}</x-slot>
                @foreach([$detail['history'], $detail['grantHistory']] as $events)
                    @foreach($events as $event)
                        <p class="text-sm break-words">{{ $event->created_at }} UTC · #{{ $event->subscription_id ?? $event->grant_id }} · {{ \App\Services\Saas\CommercialLabels::get('action', $event->action) }} · {{ __('inspectra-ui.saas_sub_actor') }} #{{ $event->actor_id }} · {{ $event->reason }}</p>
                    @endforeach
                @endforeach
            </x-filament::section>
        @endif
    @endif
    @if($usage !== null)
        <x-filament::section icon="heroicon-o-clipboard-document-list" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.saas_usage') }}</x-slot>
            @foreach($usage['rows'] as $row)
                <p>{{ $row['label'] }}: {{ number_format($row['used']) }} / {{ $row['limit'] === null ? __('inspectra-ui.saas_usage_unlimited') : number_format($row['limit']) }}</p>
            @endforeach
        </x-filament::section>
    @endif
</x-filament-panels::page>
