<?php
namespace Tests\Feature;
use App\Models\{Site,TenantMembership};
use App\Tenancy\TenantContext;
use App\Filament\Tenant\Resources\{SiteResource,BuildingResource};
use Illuminate\Support\Facades\{Artisan,DB};
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\TestCase;
class LocationSecurityTest extends TestCase {
    protected function setUp(): void {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite' || config('database.connections.sqlite.database') !== ':memory:' || !empty(config('database.connections.sqlite.url')) || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('Unsafe testing database.');
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate',['--force'=>true]) !== 0) throw new \RuntimeException(Artisan::output());
    }
    private function activate(string $role): TenantMembership { $m=TenantMembership::factory()->create(['role'=>$role]); $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id); return $m; }
    private function data(): array { return ['code'=>'HQ','name'=>'Head office','is_active'=>true]; }
    public function test_direct_cross_tenant_edit_is_denied(): void {
        $a=$this->activate('owner'); $site=Site::create($this->data());
        $b=$this->activate('owner');
        $this->get('/app/'.$b->tenant_id.'/sites/'.$site->id.'/edit')->assertNotFound();
    }
    public function test_role_downgrade_denies_save(): void {
        $m=$this->activate('owner'); $site=Site::create($this->data());
        $m->role='viewer'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class);
        SiteResource::validatedData($this->data(),$site);
    }
    public function test_revocation_denies_save(): void {
        $m=$this->activate('owner'); $site=Site::create($this->data());
        $m->status='inactive'; $m->saveOrFail();
        $this->expectException(AuthorizationException::class);
        SiteResource::validatedData($this->data(),$site);
    }
    public function test_same_code_in_distinct_tenants_is_allowed(): void {
        $this->activate('owner'); Site::create(SiteResource::validatedData($this->data()));
        $this->activate('owner'); Site::create(SiteResource::validatedData($this->data()));
        $this->assertSame(1,Site::query()->count());
        $this->assertSame(2,DB::table('sites')->count());
    }
    public function test_forged_parent_on_edit_is_denied(): void {
        $this->activate('owner'); $foreign=Site::create($this->data());
        $this->activate('owner'); $local=Site::create($this->data());
        $building=\App\Models\Building::create($this->data()+['site_id'=>$local->id]);
        $this->expectException(ValidationException::class);
        BuildingResource::validatedData($this->data()+['site_id'=>$foreign->id],$building);
    }
}
