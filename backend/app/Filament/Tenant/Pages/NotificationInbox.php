<?php

namespace App\Filament\Tenant\Pages;

use App\Services\Notifications\ReminderInbox;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class NotificationInbox extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-bell-alert';
    protected static ?int $navigationSort = 20;
    protected static string|\UnitEnum|null $navigationGroup = 'monitoring';
    protected string $view = 'inspectra.notification-inbox';
    protected static ?string $slug = 'notifications';
    #[Locked] public string $subject = '';

    #[Locked] public ?string $cursor = null;
    #[Locked] public array $history = [];
    public static function getNavigationLabel(): string { return __('inspectra-ui.reminder_title'); }
    public function getTitle(): string { return static::getNavigationLabel(); }
    public static function canAccess(): bool { return app(ReminderInbox::class)->canAccess(); }
    private function identity(): string { return auth()->id().':'.app(TenantContext::class)->id(); }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->subject = $this->identity(); }
    public function hydrate(): void { abort_unless(static::canAccess() && $this->subject === $this->identity(), 403); }
    public function markRead(string $id): void { $this->hydrate(); app(ReminderInbox::class)->markRead($id); }
    public function older(): void
    {
        $this->hydrate();
        $next=app(ReminderInbox::class)->page($this->cursor)['next'];
        if ($next!==null) {
            $this->history[]=$this->cursor;
            $this->cursor=$next;
            // Bounded client state; newest remains available.
            if (count($this->history)>100) array_shift($this->history);
        }
    }
    public function newer(): void { $this->hydrate(); if ($this->history) $this->cursor=array_pop($this->history); }
    public function newest(): void { $this->hydrate(); $this->cursor=null;$this->history=[]; }
    protected function getViewData(): array
    {
        $this->hydrate();
        $page=app(ReminderInbox::class)->page($this->cursor);
        return ['reminders'=>$page['items'],'next'=>$page['next']];
    }
}
