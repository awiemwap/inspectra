<?php

namespace App\Services\Saas;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Platform-only commercial metadata. No tenant assignment or feature enforcement. */
final class PlanCatalog
{
    public const PAGE_SIZE = 25;

    public static function authorized(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && User::query()->whereKey($user->getKey())->where('is_super_admin', true)->exists();
    }

    private function actor(): int
    {
        abort_unless(self::authorized(), 403);

        return (int) auth()->id();
    }

    private function lockActor(int $id): void
    {
        abort_unless((int) auth()->id() === $id, 403);
        $actor = User::query()->whereKey($id)->lockForUpdate()->first();
        abort_unless($actor?->is_super_admin === true, 403);
    }

    private function conflict(string $message = 'inspectra-ui.saas_conflict'): never
    {
        throw ValidationException::withMessages(['catalog' => __($message)]);
    }

    private function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    private function decode(string $value): array
    {
        $decoded = json_decode($value, true, 32, JSON_THROW_ON_ERROR);
        abort_unless(is_array($decoded), 409, __('inspectra-ui.saas_corrupt'));

        return $decoded;
    }

    private function lockPlan(int $id): object
    {
        abort_unless($id > 0, 404);
        $plan = DB::table('subscription_plans')->where('id', $id)->lockForUpdate()->first();
        abort_unless($plan, 404);

        return $plan;
    }

    private function findVersion(int $plan, int $id, bool $lock = false): object
    {
        abort_unless($plan > 0 && $id > 0, 404);
        $query = DB::table('subscription_plan_versions')->where('plan_id', $plan)->where('id', $id);
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($row, 404);

        return $row;
    }

    /** Canonical version snapshot used by both UI and append-only events. */
    public function snapshot(object $row): array
    {
        abort_unless((int) $row->registry_version === SaasRegistry::VERSION
            && in_array($row->status, ['draft', 'published'], true), 409, __('inspectra-ui.saas_corrupt'));
        abort_unless(($row->status === 'draft' && (int) $row->draft_slot === 1 && $row->published_at === null)
            || ($row->status === 'published' && $row->draft_slot === null && $row->published_at !== null),
            409, __('inspectra-ui.saas_corrupt'));
        $settings = [
            'name' => $row->name, 'description' => $row->description ?? '',
            'currency' => $row->currency, 'billing_interval' => $row->billing_interval,
            'price_minor' => $row->price_minor === null ? null : (int) $row->price_minor,
            'feature_flags' => $this->decode($row->feature_flags),
            'quota_limits' => $this->decode($row->quota_limits),
        ];
        foreach ($settings['quota_limits'] as $quota) {
            abort_unless(is_array($quota) && count($quota) === 2
                && array_key_exists('mode', $quota) && array_key_exists('limit', $quota)
                && ($quota['limit'] === null || is_int($quota['limit'])), 409, __('inspectra-ui.saas_corrupt'));
        }
        $registry = app(SaasRegistry::class);
        // Revalidate stored snapshots at read/clone/publish; no silent defaults.
        $normalized = $registry->normalize($registry->editor($settings), $row->status === 'published');
        // JSON engines may reorder object keys; normalize canonical ordering.
        return [
            'id' => (int) $row->id, 'plan_id' => (int) $row->plan_id,
            'version_number' => (int) $row->version_number, 'edit_revision' => (int) $row->edit_revision,
            'registry_version' => (int) $row->registry_version, 'status' => $row->status,
            'published_at' => $row->published_at, 'settings' => $normalized,
        ];
    }

    private function columns(array $settings): array
    {
        return [
            'name' => $settings['name'], 'description' => $settings['description'],
            'currency' => $settings['currency'], 'billing_interval' => $settings['billing_interval'],
            'price_minor' => $settings['price_minor'], 'feature_flags' => $this->json($settings['feature_flags']),
            'quota_limits' => $this->json($settings['quota_limits']),
        ];
    }

    private function event(int $actor, string $action, string $reason, ?array $before, array $after): void
    {
        DB::table('subscription_plan_events')->insert([
            'plan_id' => $after['plan_id'], 'version_id' => $after['id'], 'actor_id' => $actor,
            'action' => $action, 'edit_revision' => $after['edit_revision'], 'reason' => $reason,
            'before_snapshot' => $before === null ? null : $this->json($before),
            'after_snapshot' => $this->json($after), 'created_at' => now('UTC'),
        ]);
    }

    private function insertDraft(int $plan, int $number, array $settings): array
    {
        $id = DB::table('subscription_plan_versions')->insertGetId([
            'plan_id' => $plan, 'version_number' => $number, 'edit_revision' => 0,
            'registry_version' => SaasRegistry::VERSION, 'status' => 'draft', 'draft_slot' => 1,
            'published_at' => null, 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
        ] + $this->columns($settings));

        return $this->snapshot($this->findVersion($plan, (int) $id, true));
    }

    public function create(mixed $slug, mixed $name, mixed $reason): array
    {
        $actor = $this->actor();
        $registry = app(SaasRegistry::class);
        $slug = $registry->slug($slug);
        $reason = $registry->reason($reason);
        $settings = $registry->normalize($registry->blank($name));

        try {
            return DB::transaction(function () use ($actor, $slug, $reason, $settings): array {
                $this->lockActor($actor);
                if (DB::table('subscription_plans')->where('slug', $slug)->exists()) {
                    $this->conflict('inspectra-ui.saas_duplicate_slug');
                }
                $plan = (int) DB::table('subscription_plans')->insertGetId([
                    'slug' => $slug, 'created_at' => now('UTC'), 'updated_at' => now('UTC'),
                ]);
                $draft = $this->insertDraft($plan, 1, $settings);
                $this->event($actor, 'create', $reason, null, $draft);

                return $draft;
            }, 1);
        } catch (UniqueConstraintViolationException) {
            $this->conflict('inspectra-ui.saas_duplicate_slug');
        }
    }

    private function assertDraft(object $row, int $expected): void
    {
        if ($row->status !== 'draft' || (int) $row->draft_slot !== 1) {
            $this->conflict('inspectra-ui.saas_immutable');
        }
        if ($expected < 0 || (int) $row->edit_revision !== $expected || $expected >= 2_147_483_646) {
            $this->conflict();
        }
    }

    public function save(int $plan, int $id, int $expected, array $draft, mixed $reason): array
    {
        $actor = $this->actor();
        $registry = app(SaasRegistry::class);
        $reason = $registry->reason($reason);
        $settings = $registry->normalize($draft);

        return DB::transaction(function () use ($actor, $plan, $id, $expected, $settings, $reason): array {
            $this->lockActor($actor);
            $this->lockPlan($plan);
            $row = $this->findVersion($plan, $id, true);
            $this->assertDraft($row, $expected);
            $before = $this->snapshot($row);
            if ($before['settings'] === $settings) {
                return $before;
            }
            $count = DB::table('subscription_plan_versions')->where('plan_id', $plan)->where('id', $id)
                ->where('status', 'draft')->where('edit_revision', $expected)
                ->update($this->columns($settings) + ['edit_revision' => $expected + 1, 'updated_at' => now('UTC')]);
            abort_unless($count === 1, 409, __('inspectra-ui.saas_conflict'));
            $after = $this->snapshot($this->findVersion($plan, $id, true));
            $this->event($actor, 'save', $reason, $before, $after);

            return $after;
        }, 1);
    }

    /** Publish saved draft only. No public sellable/activation flag exists here. */
    public function publish(int $plan, int $id, int $expected, mixed $reason): array
    {
        $actor = $this->actor();
        $registry = app(SaasRegistry::class);
        $reason = $registry->reason($reason);

        return DB::transaction(function () use ($actor, $registry, $plan, $id, $expected, $reason): array {
            $this->lockActor($actor);
            $this->lockPlan($plan);
            $row = $this->findVersion($plan, $id, true);
            $this->assertDraft($row, $expected);
            $before = $this->snapshot($row);
            $registry->normalize($registry->editor($before['settings']), true);
            $n = DB::table('subscription_plan_versions')->where('plan_id', $plan)->where('id', $id)
                ->where('edit_revision', $expected)->where('status', 'draft')
                ->update(['status' => 'published', 'draft_slot' => null, 'published_at' => now('UTC'),
                    'edit_revision' => $expected + 1, 'updated_at' => now('UTC')]);
            abort_unless($n === 1, 409, __('inspectra-ui.saas_conflict'));
            $after = $this->snapshot($this->findVersion($plan, $id, true));
            $this->event($actor, 'publish', $reason, $before, $after);

            return $after;
        }, 1);
    }

    public function clonePublished(int $plan, int $id, mixed $reason): array
    {
        $actor = $this->actor();
        $reason = app(SaasRegistry::class)->reason($reason);
        try {
            return DB::transaction(function () use ($actor, $plan, $id, $reason): array {
                $this->lockActor($actor);
                $this->lockPlan($plan);
                $row = $this->findVersion($plan, $id, true);
                if ($row->status !== 'published') {
                    $this->conflict('inspectra-ui.saas_clone_published');
                }
                if (DB::table('subscription_plan_versions')->where('plan_id', $plan)->where('draft_slot', 1)->exists()) {
                    $this->conflict('inspectra-ui.saas_draft_exists');
                }
                $before = $this->snapshot($row);
                $last = (int) DB::table('subscription_plan_versions')->where('plan_id', $plan)->max('version_number');
                abort_if($last >= 2_147_483_646, 409, __('inspectra-ui.saas_conflict'));
                $after = $this->insertDraft($plan, $last + 1, $before['settings']);
                // The new revision's audit chain starts at zero. Clone source is
                // explicitly captured in the before snapshot of this first event.
                $this->event($actor, 'clone', $reason, $before, $after);

                return $after;
            }, 1);
        } catch (UniqueConstraintViolationException) {
            $this->conflict('inspectra-ui.saas_draft_exists');
        }
    }

    private function pageOffset(int $page): int
    {
        abort_unless($page >= 1 && $page <= 100000, 422);
        return ($page - 1) * self::PAGE_SIZE;
    }

    public function plans(string $search = '', int $page = 1): array
    {
        $actor = $this->actor();
        $search = app(SaasRegistry::class)->text($search, 80, 'search', false);
        $rows = DB::table('subscription_plans')->select('id', 'slug')
            ->when($search !== '', fn ($q) => $q->where('slug', 'like', '%'.$search.'%'))
            ->orderByDesc('id')->offset($this->pageOffset($page))->limit(self::PAGE_SIZE + 1)->get();
        abort_unless($this->actor() === $actor, 403);

        return ['rows' => $rows->take(self::PAGE_SIZE)->all(), 'more' => $rows->count() > self::PAGE_SIZE];
    }

    public function versions(int $plan, int $page = 1): array
    {
        $actor = $this->actor();
        $identity = DB::table('subscription_plans')->where('id', $plan)->first(['id', 'slug']);
        abort_unless($identity, 404);
        $rows = DB::table('subscription_plan_versions')->where('plan_id', $plan)
            ->orderByDesc('version_number')->offset($this->pageOffset($page))->limit(self::PAGE_SIZE + 1)
            ->get(['id', 'version_number', 'edit_revision', 'status', 'name', 'published_at']);
        abort_unless($this->actor() === $actor, 403);

        return ['plan' => $identity, 'rows' => $rows->take(self::PAGE_SIZE)->all(), 'more' => $rows->count() > self::PAGE_SIZE];
    }

    public function version(int $plan, int $id): array
    {
        $actor = $this->actor();
        $snapshot = $this->snapshot($this->findVersion($plan, $id));
        abort_unless($this->actor() === $actor, 403);

        return $snapshot;
    }

    public function history(int $plan, int $id): array
    {
        $actor = $this->actor();
        $this->findVersion($plan, $id);
        $rows = DB::table('subscription_plan_events')->where('plan_id', $plan)->where('version_id', $id)
            ->orderByDesc('edit_revision')->limit(25)->get(['action', 'actor_id', 'reason', 'edit_revision', 'created_at']);
        abort_unless($this->actor() === $actor, 403);

        return $rows->all();
    }
}
