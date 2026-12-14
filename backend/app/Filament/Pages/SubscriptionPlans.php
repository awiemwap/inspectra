<?php

namespace App\Filament\Pages;

use App\Services\Saas\PlanCatalog;
use App\Services\Saas\SaasRegistry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

final class SubscriptionPlans extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?int $navigationSort = 10;
    protected static string|\UnitEnum|null $navigationGroup = 'subscription';
    protected string $view = 'inspectra.subscription-plans';
    protected static ?string $slug = 'subscription-plans';

    public string $newSlug = '';
    public string $newName = '';
    public string $createReason = '';
    public string $search = '';
    public string $reason = '';
    public array $draft = [];

    #[Locked] public string $appliedSearch = '';
    #[Locked] public int $planPage = 1;
    #[Locked] public int $versionPage = 1;
    #[Locked] public ?int $selectedPlan = null;
    #[Locked] public ?int $selectedVersion = null;
    #[Locked] public int $revision = 0;
    #[Locked] public string $status = '';
    #[Locked] public array $saved = [];

    public static function canAccess(): bool
    {
        return PlanCatalog::authorized();
    }

    public static function getNavigationLabel(): string
    {
        return __('inspectra-ui.saas_catalog');
    }

    public function getTitle(): string
    {
        return __('inspectra-ui.saas_catalog');
    }

    private function guard(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function mount(): void
    {
        $this->guard();
    }

    public function hydrate(): void
    {
        $this->guard();
    }

    private function catalog(): PlanCatalog
    {
        $this->guard();

        return app(PlanCatalog::class);
    }

    private function loadSnapshot(array $snapshot): void
    {
        $this->selectedPlan = $snapshot['plan_id'];
        $this->selectedVersion = $snapshot['id'];
        $this->revision = $snapshot['edit_revision'];
        $this->status = $snapshot['status'];
        $this->saved = $this->draft = app(SaasRegistry::class)->editor($snapshot['settings']);
        $this->reason = '';
        $this->resetValidation();
    }

    private function requireSelection(): array
    {
        $this->guard();
        abort_unless($this->selectedPlan !== null && $this->selectedVersion !== null, 404);

        return [$this->selectedPlan, $this->selectedVersion];
    }

    private function notice(string $message): void
    {
        Notification::make()->title(__($message))->success()->send();
    }

    public function createPlan(): void
    {
        $catalog = $this->catalog();
        // Use a common reason validation field internally, but show errors
        // for createReason next to the create form.
        try {
            $snapshot = $catalog->create($this->newSlug, $this->newName, $this->createReason);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            if (isset($errors['reason'])) {
                $errors['createReason'] = $errors['reason'];
                unset($errors['reason']);
            }
            if (isset($errors['draft.name'])) {
                $errors['newName'] = $errors['draft.name'];
                unset($errors['draft.name']);
            }
            throw ValidationException::withMessages($errors);
        }
        $this->loadSnapshot($snapshot);
        $this->newSlug = $this->newName = $this->createReason = $this->search = $this->appliedSearch = '';
        $this->planPage = $this->versionPage = 1;
        $this->notice('inspectra-ui.saas_created');
    }

    public function applySearch(): void
    {
        $this->guard();
        $this->appliedSearch = app(SaasRegistry::class)->text($this->search, 80, 'search', false);
        $this->planPage = 1;
    }

    public function nextPlans(): void
    {
        if ($this->catalog()->plans($this->appliedSearch, $this->planPage)['more'] && 100000 > $this->planPage) {
            $this->planPage++;
        }
    }

    public function previousPlans(): void
    {
        $this->guard();
        $this->planPage = max(1, $this->planPage - 1);
    }

    public function selectPlan(int $id): void
    {
        $catalog = $this->catalog();
        $rows = $catalog->versions($id)['rows'];
        abort_unless($rows !== [], 409, __('inspectra-ui.saas_corrupt'));
        $this->versionPage = 1;
        $this->loadSnapshot($catalog->version($id, (int) $rows[0]->id));
    }

    public function selectVersion(int $id): void
    {
        [$plan] = $this->requireSelection();
        $this->loadSnapshot($this->catalog()->version($plan, $id));
    }

    public function nextVersions(): void
    {
        [$plan] = $this->requireSelection();
        if ($this->catalog()->versions($plan, $this->versionPage)['more'] && 100000 > $this->versionPage) {
            $this->versionPage++;
        }
    }

    public function previousVersions(): void
    {
        $this->guard();
        $this->versionPage = max(1, $this->versionPage - 1);
    }

    public function reloadVersion(): void
    {
        [$plan, $version] = $this->requireSelection();
        $this->loadSnapshot($this->catalog()->version($plan, $version));
    }

    public function saveDraft(): void
    {
        [$plan, $version] = $this->requireSelection();
        $this->loadSnapshot($this->catalog()->save($plan, $version, $this->revision, $this->draft, $this->reason));
        $this->notice('inspectra-ui.saas_saved');
    }

    public function publishDraft(): void
    {
        [$plan, $version] = $this->requireSelection();
        // Validate complete payload and require all edit changes saved before
        // publishing. Service separately checks the saved DB row + revision.
        $registry = app(SaasRegistry::class);
        if ($registry->normalize($this->draft) !== $registry->normalize($this->saved)) {
            throw ValidationException::withMessages(['catalog' => __('inspectra-ui.saas_save_first')]);
        }
        $this->loadSnapshot($this->catalog()->publish($plan, $version, $this->revision, $this->reason));
        $this->notice('inspectra-ui.saas_published');
    }

    public function cloneVersion(): void
    {
        [$plan, $version] = $this->requireSelection();
        $this->loadSnapshot($this->catalog()->clonePublished($plan, $version, $this->reason));
        $this->versionPage = 1;
        $this->notice('inspectra-ui.saas_cloned');
    }

    protected function getViewData(): array
    {
        $catalog = $this->catalog();
        $versions = $this->selectedPlan === null ? null : $catalog->versions($this->selectedPlan, $this->versionPage);
        $history = $this->selectedPlan === null || $this->selectedVersion === null
            ? [] : $catalog->history($this->selectedPlan, $this->selectedVersion);

        return [
            'plans' => $catalog->plans($this->appliedSearch, $this->planPage),
            'versions' => $versions, 'history' => $history,
            'featureDefinitions' => SaasRegistry::FEATURES, 'quotaDefinitions' => SaasRegistry::QUOTAS,
            'currencies' => SaasRegistry::CURRENCIES,
            'intervals' => [
                'monthly' => __('inspectra-ui.saas_monthly'),
                'yearly' => __('inspectra-ui.saas_yearly'),
                'trial' => __('inspectra-ui.saas_trial'),
            ],
            'statuses' => ['draft' => __('inspectra-ui.saas_draft'), 'published' => __('inspectra-ui.saas_published_status')],
            'events' => ['create' => __('inspectra-ui.saas_event_create'), 'save' => __('inspectra-ui.saas_event_save'),
                'publish' => __('inspectra-ui.saas_event_publish'), 'clone' => __('inspectra-ui.saas_event_clone')],
        ];
    }
}
