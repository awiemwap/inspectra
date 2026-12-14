<?php
namespace App\Filament\Tenant\Pages;
use App\Services\Saas\{OwnerMembers,MemberInvitations};
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
final class UserManagement extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'workspace';
    protected string $view='inspectra.user-management';
    protected static ?string $slug='user-management';
    #[Locked] public string $subject='';
    public string $name='', $email='', $role='viewer', $password='', $password_confirmation='';
    public string $inviteEmail='', $inviteRole='viewer';
    #[Locked] public ?bool $inviteSent=null;
    public static function getNavigationLabel(): string {return __('inspectra-ui.members_title');}
    public function getTitle(): string {return static::getNavigationLabel();}
    public static function canAccess(): bool {return app(OwnerMembers::class)->canAccess();}
    private function identity(): string {return auth()->id().':'.app(TenantContext::class)->id();}
    public function mount(): void {abort_unless(static::canAccess(),403);$this->subject=$this->identity();}
    public function hydrate(): void {abort_unless(static::canAccess() && $this->subject===$this->identity(),403);}
    public function addMember(): void {$this->hydrate();try {app(OwnerMembers::class)->create($this->only(['name','email','role','password','password_confirmation']));$this->reset('name','email','role');} finally {$this->reset('password','password_confirmation');}}
    public function changeMember(string $id,string $action,?string $role=null): void {$this->hydrate();app(OwnerMembers::class)->change($id,$action,$role);}
    public function inviteMember(): void
    {
        $this->hydrate(); $this->inviteSent=null;
        $this->inviteSent=app(MemberInvitations::class)->issue($this->inviteEmail,$this->inviteRole);
        $this->reset('inviteEmail','inviteRole');
    }
    public function resendInvitation(string $id): void {$this->hydrate();$this->inviteSent=null;$this->inviteSent=app(MemberInvitations::class)->resend($id);}
    public function cancelInvitation(string $id): void {$this->hydrate();$this->inviteSent=null;app(MemberInvitations::class)->cancel($id);}
    protected function getViewData(): array
    {
        $this->hydrate();
        return app(OwnerMembers::class)->listing()+['invitations'=>app(MemberInvitations::class)->listing(),'invitesEnabled'=>MemberInvitations::enabled()];
    }
}
