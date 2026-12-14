<?php

namespace App\Filament\Tenant\Pages;

use App\Services\Notifications\ReminderInbox;
use App\Tenancy\TenantContext;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;

final class NotificationInbox extends Page
{
    protected string $view = 'inspectra.notification-inbox';
    protected static ?string $slug = 'notifications';
    #[Locked] public string $subject = '';

    public static function getNavigationLabel(): string { return __('inspectra-ui.reminder_title'); }
    public function getTitle(): string { return static::getNavigationLabel(); }
    public static function canAccess(): bool { return app(ReminderInbox::class)->canAccess(); }
    private function identity(): string { return auth()->id().':'.app(TenantContext::class)->id(); }
    public function mount(): void { abort_unless(static::canAccess(), 403); $this->subject = $this->identity(); }
    public function hydrate(): void { abort_unless(static::canAccess() && $this->subject === $this->identity(), 403); }
    public function markRead(string $id): void { $this->hydrate(); app(ReminderInbox::class)->markRead($id); }
    protected function getViewData(): array { $this->hydrate(); return ['reminders'=>app(ReminderInbox::class)->listing()]; }
}
