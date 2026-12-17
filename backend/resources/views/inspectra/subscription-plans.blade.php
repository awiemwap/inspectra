<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('inspectra-ui.saas_catalog_help') }}</p>
    @error('catalog') <p class="text-sm text-danger-600" role="alert">{{ $message }}</p> @enderror
    <x-filament::section icon="heroicon-o-plus-circle" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.saas_create_plan') }}</x-slot>
        <form wire:submit="createPlan" class="inspectra-action-form space-y-3">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_slug') }}
                    <x-filament::input.wrapper prefix-icon="heroicon-o-tag"><x-filament::input wire:model="newSlug" maxlength="80" required /></x-filament::input.wrapper>
                    @error('newSlug') <span role="alert" class="text-danger-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_name') }}
                    <x-filament::input.wrapper prefix-icon="heroicon-o-identification"><x-filament::input wire:model="newName" maxlength="120" required /></x-filament::input.wrapper>
                    @error('newName') <span role="alert" class="text-danger-600">{{ $message }}</span> @enderror
                </label>
            </div>
            <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_reason') }}
                <x-filament::input.wrapper prefix-icon="heroicon-o-chat-bubble-left-ellipsis"><x-filament::input wire:model="createReason" maxlength="250" required /></x-filament::input.wrapper>
                @error('createReason') <span role="alert" class="text-danger-600">{{ $message }}</span> @enderror
            </label>
            <x-filament::button icon="heroicon-o-plus-circle" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_create_draft') }}</x-filament::button>
        </form>
    </x-filament::section>

    <x-filament::section icon="heroicon-o-rectangle-stack" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.saas_plan_list') }}</x-slot>
        <form wire:submit="applySearch" class="flex flex-wrap items-end gap-2 mb-3">
            <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_search') }}
                <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass"><x-filament::input wire:model="search" maxlength="80" /></x-filament::input.wrapper>
                @error('search') <span role="alert" class="text-danger-600">{{ $message }}</span> @enderror
            </label>
            <x-filament::button icon="heroicon-o-magnifying-glass" type="submit" color="gray">{{ __('inspectra-ui.saas_search') }}</x-filament::button>
        </form>
        <div class="flex flex-wrap gap-2">
            @forelse($plans['rows'] as $plan)
                <x-filament::button wire:key="saas-plan-{{ $plan->id }}" wire:click="selectPlan({{ (int) $plan->id }})" :color="$selectedPlan === (int) $plan->id ? 'primary' : 'gray'">{{ $plan->slug }}</x-filament::button>
            @empty
                <p>{{ __('inspectra-ui.saas_no_plans') }}</p>
            @endforelse
        </div>
        <div class="flex items-center gap-2 mt-3">
            <x-filament::button color="gray" wire:click="previousPlans" :disabled="$planPage <= 1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
            <span class="text-sm">{{ $planPage }}</span>
            <x-filament::button color="gray" wire:click="nextPlans" :disabled="!$plans['more']">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
        </div>
    </x-filament::section>

    @if($versions !== null)
        <x-filament::section icon="heroicon-o-document-duplicate" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.saas_versions') }} — {{ $versions['plan']->slug }}</x-slot>
            <p class="text-sm mb-2">{{ __('inspectra-ui.saas_select_hint') }}</p>
            <div class="overflow-x-auto">
                <table class="inspectra-data-table w-full text-sm text-left">
                    <thead><tr>
                        <th class="p-2">{{ __('inspectra-ui.saas_version') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_name') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_status') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_actions') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach($versions['rows'] as $version)
                            <tr wire:key="saas-version-{{ $version->id }}" class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $version->version_number }}</td>
                                <td class="p-2">{{ $version->name }}</td>
                                <td class="p-2"><x-filament::badge :color="$version->status === 'published' ? 'success' : 'warning'">{{ $statuses[$version->status] ?? $version->status }}</x-filament::badge></td>
                                <td class="p-2"><x-filament::button size="sm" :color="$selectedVersion === (int) $version->id ? 'primary' : 'gray'" wire:click="selectVersion({{ (int) $version->id }})">{{ __('inspectra-ui.saas_select') }}</x-filament::button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex items-center gap-2 mt-3">
                <x-filament::button color="gray" wire:click="previousVersions" :disabled="$versionPage <= 1">{{ __('inspectra-ui.saas_previous') }}</x-filament::button>
                <span class="text-sm">{{ $versionPage }}</span>
                <x-filament::button color="gray" wire:click="nextVersions" :disabled="!$versions['more']">{{ __('inspectra-ui.saas_next') }}</x-filament::button>
            </div>
        </x-filament::section>
    @endif

    @if($selectedVersion !== null)
        <x-filament::section icon="heroicon-o-rectangle-stack" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.saas_details') }}</x-slot>
            <div class="flex flex-wrap items-center gap-2 mb-3">
                <x-filament::badge :color="$status === 'published' ? 'success' : 'warning'">{{ $statuses[$status] }}</x-filament::badge>
                <span class="text-sm">{{ __('inspectra-ui.saas_revision') }}: {{ $revision }}</span>
                @if($status === 'published') <span class="text-sm">{{ __('inspectra-ui.saas_immutable') }}</span> @endif
            </div>
            @php($readonly = $status !== 'draft')
            <div wire:key="saas-editor-{{ $selectedVersion }}-{{ $revision }}" class="space-y-4">
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_name') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-identification"><x-filament::input wire:model="draft.name" maxlength="120" :disabled="$readonly" /></x-filament::input.wrapper>
                    </label>
                    <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_currency') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-banknotes"><x-filament::input.select wire:model="draft.currency" :disabled="$readonly">
                            @foreach($currencies as $currency) <option value="{{ $currency }}">{{ $currency }}</option> @endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_interval') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-calendar-days"><x-filament::input.select wire:model="draft.billing_interval" :disabled="$readonly">
                            @foreach($intervals as $value => $label) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                        </x-filament::input.select></x-filament::input.wrapper>
                    </label>
                    <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_price') }}
                        <x-filament::input.wrapper prefix-icon="heroicon-o-banknotes"><x-filament::input type="text" inputmode="numeric" wire:model="draft.price_minor" :disabled="$readonly" maxlength="13" /></x-filament::input.wrapper>
                        <span class="text-xs text-gray-500">{{ __('inspectra-ui.saas_price_help') }}</span>
                    </label>
                </div>
                <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_description') }}
                    <textarea class="block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900" wire:model="draft.description" maxlength="1000" rows="3" @disabled($readonly)></textarea>
                </label>
                <h3 class="text-base font-semibold">{{ __('inspectra-ui.saas_features') }}</h3>
                <p class="text-sm">{{ __('inspectra-ui.saas_features_help') }}</p>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                    @foreach($saved['features'] ?? [] as $idx => $entry)
                        @php($definition = $featureDefinitions[$entry['key']])
                        <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-3" wire:key="saas-feature-{{ $selectedVersion }}-{{ $idx }}">
                            <label class="flex items-center gap-2 text-sm font-medium">
                                <x-filament::input.checkbox wire:model="draft.features.{{ $idx }}.enabled" :disabled="$readonly" />
                                <span>{{ __($definition['label']) }}</span>
                                @if(in_array($entry['key'], ['findings.risk','findings.corrective','work_orders.core','work_orders.sla','dashboard.advanced'], true))
                                    <span class="text-xs text-gray-500">{{ __('followup.legacy_flag') }}</span>
                                @endif
                            </label>
                            <p class="text-xs text-gray-500 mt-1">{{ $entry['key'] }}</p>
                            @if($definition['depends'] !== [])
                                <p class="text-xs mt-1">{{ __('inspectra-ui.saas_requires') }}: {{ implode(', ', array_map(fn ($key) => __($featureDefinitions[$key]['label']), $definition['depends'])) }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                <h3 class="text-base font-semibold">{{ __('inspectra-ui.saas_quotas') }}</h3>
                <p class="text-sm">{{ __('inspectra-ui.saas_quotas_help') }}</p>
                <div class="space-y-3">
                    @foreach($saved['quotas'] ?? [] as $idx => $entry)
                        <div class="grid grid-cols-1 items-end gap-2 md:grid-cols-3" wire:key="saas-quota-{{ $selectedVersion }}-{{ $idx }}">
                            <div class="text-sm font-medium">{{ __($quotaDefinitions[$entry['key']]) }}<p class="text-xs text-gray-500">{{ $entry['key'] }}</p></div>
                            <label class="block text-sm">{{ __('inspectra-ui.saas_quota_mode') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-adjustments-horizontal"><x-filament::input.select wire:model="draft.quotas.{{ $idx }}.mode" :disabled="$readonly">
                                    <option value="limited">{{ __('inspectra-ui.saas_limited') }}</option>
                                    <option value="unlimited">{{ __('inspectra-ui.saas_unlimited') }}</option>
                                </x-filament::input.select></x-filament::input.wrapper>
                            </label>
                            <label class="block text-sm">{{ __('inspectra-ui.saas_limit') }}
                                <x-filament::input.wrapper prefix-icon="heroicon-o-adjustments-horizontal"><x-filament::input type="text" inputmode="numeric" wire:model="draft.quotas.{{ $idx }}.limit" :disabled="$readonly" maxlength="16" /></x-filament::input.wrapper>
                            </label>
                        </div>
                    @endforeach
                </div>
                @foreach($errors->getMessages() as $field => $messages)
                    @if($field === 'draft' || str_starts_with($field, 'draft.'))
                        @foreach($messages as $message)<p class="text-sm text-danger-600" role="alert">{{ $message }}</p>@endforeach
                    @endif
                @endforeach
                <label class="block text-sm font-medium">{{ __('inspectra-ui.saas_reason') }}
                    <x-filament::input.wrapper prefix-icon="heroicon-o-chat-bubble-left-ellipsis"><x-filament::input wire:model="reason" maxlength="250" /></x-filament::input.wrapper>
                    @error('reason') <span role="alert" class="text-danger-600">{{ $message }}</span> @enderror
                </label>
                <div class="flex flex-wrap gap-2">
                    @if($status === 'draft')
                        <x-filament::button wire:click="saveDraft" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_save') }}</x-filament::button>
                        <x-filament::button color="success" wire:click="publishDraft" wire:confirm="{{ __('inspectra-ui.saas_publish_confirm') }}" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_publish') }}</x-filament::button>
                    @else
                        <x-filament::button wire:click="cloneVersion" wire:loading.attr="disabled">{{ __('inspectra-ui.saas_clone') }}</x-filament::button>
                    @endif
                    <x-filament::button color="gray" wire:click="reloadVersion">{{ __('inspectra-ui.saas_reload') }}</x-filament::button>
                </div>
            </div>
        </x-filament::section>
        <x-filament::section icon="heroicon-o-rectangle-stack" icon-color="primary" icon-size="md">
            <x-slot name="heading">{{ __('inspectra-ui.saas_audit') }}</x-slot>
            <div class="overflow-x-auto">
                <table class="inspectra-data-table w-full text-sm text-left">
                    <thead><tr>
                        <th class="p-2">{{ __('inspectra-ui.saas_revision') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_actions') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_actor') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_reason') }}</th>
                        <th class="p-2">{{ __('inspectra-ui.saas_date') }}</th>
                    </tr></thead>
                    <tbody>
                        @foreach($history as $event)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="p-2">{{ $event->edit_revision }}</td>
                                <td class="p-2">{{ $events[$event->action] ?? $event->action }}</td>
                                <td class="p-2">{{ $event->actor_id }}</td>
                                <td class="p-2">{{ $event->reason }}</td>
                                <td class="p-2">{{ $event->created_at }} UTC</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
