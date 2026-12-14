<x-filament-panels::page>
    <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('inspectra-ui.reminder_window') }}</p>
    @forelse($reminders as $reminder)
        <x-filament::section wire:key="reminder-{{ $reminder->id }}">
            <x-slot name="heading">{{ \App\Services\Notifications\ReminderInbox::label($reminder->kind) }}</x-slot>
            <p>{{ __('inspectra-ui.reminder_deadline') }}: {{ $reminder->due_at }} UTC</p>
            @if(in_array($reminder->kind, ['inspection_overdue','inspection_escalated','work_order_overdue','work_order_escalated'], true))
                <p>{{ __('inspectra-ui.reminder_reference') }}: {{ $reminder->reference }} · {{ $reminder->subject_id }}</p>
            @endif
            <div class="flex flex-wrap gap-2">
                @if(in_array($reminder->kind,['inspection_overdue','inspection_escalated'],true))
                    <x-filament::button tag="a" color="gray" href="{{ \App\Filament\Tenant\Resources\InspectionTaskResource::getUrl('index') }}">{{ __('inspectra-ui.reminder_open_inspections') }}</x-filament::button>
                @elseif(in_array($reminder->kind,['work_order_overdue','work_order_escalated'],true) && app(\App\Tenancy\TenantPermissions::class)->allows('inspections.perform'))
                    <x-filament::button tag="a" color="gray" href="{{ \App\Filament\Tenant\Resources\CorrectiveFindingResource::getUrl('workOrders') }}">{{ __('inspectra-ui.reminder_open_work_orders') }}</x-filament::button>
                @elseif(in_array($reminder->kind, ['trial_ending','trial_expired'], true))
                    <x-filament::button tag="a" color="gray" href="{{ \App\Filament\Tenant\Pages\SubscriptionUsage::getUrl() }}">{{ __('inspectra-ui.saas_usage') }}</x-filament::button>
                @endif
            </div>
            @if($reminder->read_at)
                <p class="text-sm text-gray-500">{{ __('inspectra-ui.reminder_read') }}</p>
            @else
                <x-filament::button color="gray" wire:click="markRead('{{ $reminder->id }}')" wire:loading.attr="disabled">{{ __('inspectra-ui.reminder_mark_read') }}</x-filament::button>
            @endif
        </x-filament::section>
    @empty
        <x-filament::section>{{ __('inspectra-ui.reminder_empty') }}</x-filament::section>
    @endforelse
    <div class="flex flex-wrap gap-2">
        @if($cursor!==null)<x-filament::button color="gray" wire:click="newest">{{ __('inspectra-ui.reminder_newest') }}</x-filament::button>@endif
        @if(count($history))<x-filament::button color="gray" wire:click="newer">{{ __('inspectra-ui.reminder_newer') }}</x-filament::button>@endif
        @if($next!==null)<x-filament::button wire:click="older">{{ __('inspectra-ui.reminder_older') }}</x-filament::button>@endif
    </div>
</x-filament-panels::page>
