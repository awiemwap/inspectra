<x-filament-panels::page>
    <x-filament::section icon="heroicon-o-users" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.saas_q_users') }}</x-slot>
        <p>{{ $used + $reserved }} / {{ $quota['mode']==='unlimited' ? __('inspectra-ui.saas_usage_unlimited') : $quota['limit'] }}</p>
        <p>{{ __('inspectra-ui.invite_reserved',['count'=>$reserved]) }}</p>
        @error('quota') <p role="alert">{{ $message }}</p> @enderror
        @if($writable && ($quota['mode']==='unlimited' || ($used + $reserved) < $quota['limit']))
        <form wire:submit="addMember" class="inspectra-action-form inspectra-member-form grid gap-3">
            <label>{{ __('inspectra-ui.members_name') }} <x-filament::input.wrapper prefix-icon="heroicon-o-identification"><x-filament::input wire:model="name" required /></x-filament::input.wrapper></label>
            <label>{{ __('core.email') }} <x-filament::input.wrapper prefix-icon="heroicon-o-envelope"><x-filament::input type="email" wire:model="email" required /></x-filament::input.wrapper></label>
            <label>{{ __('core.role') }} <x-filament::input.wrapper prefix-icon="heroicon-o-shield-check"><x-filament::input.select wire:model="role">@foreach(\App\Services\Saas\OwnerMembers::ROLES as $r)<option value="{{ $r }}">{{ \App\Support\Ui\CoreLabels::status($r) }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
            <label>{{ __('inspectra-ui.members_password') }} <x-filament::input.wrapper prefix-icon="heroicon-o-lock-closed"><x-filament::input type="password" wire:model="password" autocomplete="new-password" required /></x-filament::input.wrapper></label>
            <label>{{ __('inspectra-ui.members_confirm') }} <x-filament::input.wrapper prefix-icon="heroicon-o-lock-closed"><x-filament::input type="password" wire:model="password_confirmation" autocomplete="new-password" required /></x-filament::input.wrapper></label>
            @foreach(['name','email','role','password','password_confirmation'] as $field) @error($field)<p role="alert">{{ $message }}</p>@enderror @endforeach
            <x-filament::button icon="heroicon-o-user-plus" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.members_add') }}</x-filament::button>
        </form>
        @endif
    </x-filament::section>
    @if($invitesEnabled || count($invitations))
    <x-filament::section icon="heroicon-o-envelope" icon-color="primary" icon-size="md">
        <x-slot name="heading">{{ __('inspectra-ui.invite_title') }}</x-slot>
        @if($inviteSent !== null)<p role="status">{{ $inviteSent ? __('inspectra-ui.invite_sent') : __('inspectra-ui.invite_mail_failed') }}</p>@endif
        @foreach(['invitation','email','role','quota'] as $field) @error($field)<p role="alert">{{ $message }}</p>@enderror @endforeach
        @if($invitesEnabled && $writable && auth()->user()?->email_verified_at && ($quota['mode']==='unlimited'||($used+$reserved)<$quota['limit']))
            <form wire:submit="inviteMember" class="inspectra-action-form inspectra-member-form grid gap-3">
                <label>{{ __('core.email') }} <x-filament::input.wrapper prefix-icon="heroicon-o-envelope"><x-filament::input type="email" wire:model="inviteEmail" required /></x-filament::input.wrapper></label>
                <label>{{ __('core.role') }} <x-filament::input.wrapper prefix-icon="heroicon-o-shield-check"><x-filament::input.select wire:model="inviteRole">@foreach(\App\Services\Saas\OwnerMembers::ROLES as $r)<option value="{{ $r }}">{{ \App\Support\Ui\CoreLabels::status($r) }}</option>@endforeach</x-filament::input.select></x-filament::input.wrapper></label>
                <x-filament::button icon="heroicon-o-envelope" type="submit" wire:loading.attr="disabled">{{ __('inspectra-ui.invite_send') }}</x-filament::button>
            </form>
        @endif
        @foreach($invitations as $invite)
            @php($pending = $invite->status==='pending' && $invite->expires_at > \App\Services\Saas\CommercialRules::now())
            <div wire:key="invite-{{ $invite->id }}" class="border-b py-3">
                <p>{{ $invite->email }} · {{ \App\Support\Ui\CoreLabels::status($invite->role) }}</p>
                <p>{{ match($invite->status) {'accepted'=>__('inspectra-ui.invite_accepted'),'cancelled'=>__('inspectra-ui.invite_cancelled'),default=>$pending?__('inspectra-ui.invite_pending'):__('inspectra-ui.invite_expired')} }} · {{ $invite->expires_at }} UTC</p>
                @if($pending)<p>{{ match($invite->mail_state) {'sent'=>__('inspectra-ui.invite_delivery_sent'),'failed'=>__('inspectra-ui.invite_delivery_failed'),default=>__('inspectra-ui.invite_delivery_pending')} }}</p>@endif
                @if($pending && auth()->user()?->email_verified_at)
                    <div class="flex flex-wrap gap-2">
                        @if($invitesEnabled && $writable)<x-filament::button color="gray" wire:click="resendInvitation('{{ $invite->id }}')" wire:loading.attr="disabled">{{ __('inspectra-ui.invite_resend') }}</x-filament::button>@endif
                        <x-filament::button color="danger" wire:click="cancelInvitation('{{ $invite->id }}')" wire:loading.attr="disabled">{{ __('inspectra-ui.invite_cancel') }}</x-filament::button>
                    </div>
                @endif
            </div>
        @endforeach
    </x-filament::section>
    @endif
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
            @elseif($quota['mode']==='unlimited'||($used+$reserved)<$quota['limit'])<x-filament::button wire:click="changeMember('{{ $member->id }}','activate')">{{ __('inspectra-ui.members_activate') }}</x-filament::button>@endif
            <x-filament::button color="danger" wire:confirm="{{ __('inspectra-ui.members_remove_confirm') }}" wire:click="changeMember('{{ $member->id }}','remove')">{{ __('inspectra-ui.members_remove') }}</x-filament::button>
        </div>
        @endif
    </x-filament::section>
    @endforeach
</x-filament-panels::page>
