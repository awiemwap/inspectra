<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">{{ __('inspectra-ui.saas_q_users') }}</x-slot>
        <p>{{ $used }} / {{ $quota['mode']==='unlimited' ? __('inspectra-ui.saas_usage_unlimited') : $quota['limit'] }}</p>
        @error('quota') <p role="alert">{{ $message }}</p> @enderror
        @if($writable && ($quota['mode']==='unlimited' || $used < $quota['limit']))
        <form wire:submit="addMember" class="grid gap-3">
            <label>{{ __('inspectra-ui.members_name') }} <x-filament::input.wrapper><x-filament::input wire:model="name" required /></x-filament::input.wrapper></label>
            <label>{{ __('core.email') }} <x-filament::input.wrapper><x-filament::input type="email" wire:model="email" required /></x-filament::input.wrapper></label>
            <label>{{ __('core.role') }} <x-filament::input.wrapper><x-filament::input.select wire:model="role">@foreach(\App\Services\Saas\OwnerMembers::ROLES as $r)<option value="{{ $r }}">{{ \App\Support\Ui\CoreLabels::status($r) }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
            <label>{{ __('inspectra-ui.members_password') }} <x-filament::input.wrapper><x-filament::input type="password" wire:model="password" autocomplete="new-password" required /></x-filament::input.wrapper></label>
            <label>{{ __('inspectra-ui.members_confirm') }} <x-filament::input.wrapper><x-filament::input type="password" wire:model="password_confirmation" autocomplete="new-password" required /></x-filament::input.wrapper></label>
            @foreach(['name','email','role','password','password_confirmation'] as $field) @error($field)<p role="alert">{{ $message }}</p>@enderror @endforeach
            <x-filament::button type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.members_add') }}</x-filament::button>
        </form>
        @endif
    </x-filament::section>
    @foreach($members as $member)
    <x-filament::section wire:key="member-{{ $member->id }}">
        <x-slot name="heading">{{ $member->name }}</x-slot>
        <p>{{ $member->email }} · {{ \App\Support\Ui\CoreLabels::status($member->role) }} · {{ \App\Support\Ui\CoreLabels::status($member->status) }}</p>
        @if($writable && $member->role !== 'owner')
        <div class="flex flex-wrap gap-2">
            @foreach(\App\Services\Saas\OwnerMembers::ROLES as $r)
                @if($r !== $member->role)<x-filament::button color="gray" wire:click="changeMember('{{ $member->id }}','role','{{ $r }}')">{{ \App\Support\Ui\CoreLabels::status($r) }}</x-filament::button>@endif
            @endforeach
            @if($member->status==='active')<x-filament::button color="warning" wire:click="changeMember('{{ $member->id }}','deactivate')">{{ __('inspectra-ui.members_deactivate') }}</x-filament::button>
            @elseif($quota['mode']==='unlimited'||$used<$quota['limit'])<x-filament::button wire:click="changeMember('{{ $member->id }}','activate')">{{ __('inspectra-ui.members_activate') }}</x-filament::button>@endif
            <x-filament::button color="danger" wire:confirm="{{ __('inspectra-ui.members_remove_confirm') }}" wire:click="changeMember('{{ $member->id }}','remove')">{{ __('inspectra-ui.members_remove') }}</x-filament::button>
        </div>
        @endif
    </x-filament::section>
    @endforeach
</x-filament-panels::page>
