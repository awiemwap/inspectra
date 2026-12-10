<?php


namespace Tests\Feature;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Safety guard: only allow SQLite in-memory testing.
        if (
            ! app()->environment('testing') ||
            config('database.default') !== 'sqlite' ||
            config('database.connections.sqlite.database') !== ':memory:' ||
            ! empty(config('database.connections.sqlite.url')) ||
            DB::connection()->getDriverName() !== 'sqlite' ||
            DB::connection()->getDatabaseName() !== ':memory:'
        ) {
            throw new RuntimeException(
                'Unsafe testing database. Only SQLite in-memory is allowed.'
            );
        }

        // Initialize temporary database.
        $exitCode = Artisan::call('migrate', [
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException(Artisan::output());
        }
    }

    public function test_regular_user_is_denied(): void
    {
        $user = User::factory()->create();

        $this->assertFalse(
            $user->fresh()->canAccessPanel(
                Filament::getPanel('admin')
            )
        );

        $this->actingAs($user)
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_super_admin_is_allowed(): void
    {
        $user = User::factory()->create();

        $user->is_super_admin = true;
        $user->saveOrFail();

        $this->assertTrue(
            $user->fresh()->canAccessPanel(
                Filament::getPanel('admin')
            )
        );

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk();
    }

    public function test_privilege_is_not_mass_assignable(): void
    {
        $this->assertFalse(
            (new User())->isFillable('is_super_admin')
        );
    }
}
