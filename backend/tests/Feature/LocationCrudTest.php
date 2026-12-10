<?php
namespace Tests\Feature;
use App\Models\{Site,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{SiteResource,BuildingResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class LocationCrudTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate',['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate(string $role): TenantMembership { $m=TenantMembership::factory()->create(['role'=>$role]); $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); return $m; }
    private function data(): array { return ['code'=>'HQ','name'=>'Head office','is_active'=>true]; }
    public function test_role_matrix(): void { foreach (['owner','admin','supervisor','inspector','viewer'] as $role) { $this->activate($role); $this->assertTrue(SiteResource::canViewAny()); $this->assertSame(in_array($role,['owner','admin','supervisor']),SiteResource::canCreate()); } }
    public function test_viewer_cannot_write(): void { $this->activate('viewer'); $this->expectException(AuthorizationException::class); SiteResource::validatedData($this->data()); }
    public function test_cross_tenant_parent_validation(): void { $this->activate('owner'); $s=Site::create($this->data()); $this->activate('owner'); $this->expectException(ValidationException::class); BuildingResource::validatedData($this->data()+['site_id'=>$s->id]); }
    public function test_duplicate_validation(): void { $this->activate('owner'); Site::create($this->data()); $this->expectException(ValidationException::class); SiteResource::validatedData($this->data()); }
    public function test_edit_and_delete_permissions(): void { $this->activate('owner'); $s=Site::create($this->data()); $this->assertTrue(SiteResource::canEdit($s)); $this->assertFalse(SiteResource::canDelete($s)); $this->assertSame('HQ',SiteResource::validatedData($this->data(),$s)['code']); $this->activate('owner'); $this->assertFalse(SiteResource::canEdit($s)); }
    public function test_tenant_id_is_not_accepted(): void { $this->activate('owner'); $this->assertArrayNotHasKey('tenant_id',SiteResource::validatedData($this->data()+['tenant_id'=>'forged'])); }
}
