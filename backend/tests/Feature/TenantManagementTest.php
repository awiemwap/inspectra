<?php
namespace Tests\Feature;
use App\Models\{User,Tenant};
use Illuminate\Support\Facades\{DB,Artisan};
use Tests\TestCase;
class TenantManagementTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDatabaseName() !== ':memory:') { throw new \RuntimeException('Unsafe testing database'); }
        if (Artisan::call('migrate',['--force'=>true]) !== 0) { throw new \RuntimeException(Artisan::output()); }
    }
    public function test_regular_user_cannot_manage_tenants(): void {
        $this->actingAs(User::factory()->create())->get('/admin/tenants')->assertForbidden();
    }
    public function test_super_admin_can_open_tenant_pages(): void {
        $user=User::factory()->create(); $user->is_super_admin=true; $user->saveOrFail();
        $tenant=Tenant::factory()->create();
        $this->actingAs($user)->get('/admin/tenants')->assertOk();
        $this->get('/admin/tenants/create')->assertOk();
        $this->get('/admin/tenants/'.$tenant->getKey().'/edit')->assertOk();
    }
}
