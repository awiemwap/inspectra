<?php

namespace Tests\Feature;

use App\Models\{Tenant, TenantMembership, User};
use App\Services\Saas\{MemberInvitations, OwnerMembers, SeatCapacity, PlanCatalog, SaasRegistry, SubscriptionPolicy, TenantSubscriptionCatalog, UsageSnapshot};
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Artisan, DB, Mail, Hash};
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class MemberInvitationTest extends TestCase
{
    private array $tokens = [];
    private const START = '2026-12-01 00:00:00';
    private const END = '2027-01-01 00:00:00';
    private const GRACE = '2027-01-08 00:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        if (!app()->environment('testing') || config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || !empty(config('database.connections.sqlite.url'))
            || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Unsafe testing database.');
        }
        DB::statement('PRAGMA foreign_keys = ON');
        if (Artisan::call('migrate', ['--force' => true]) !== 0) throw new \RuntimeException(Artisan::output());
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-13 00:00:00', 'UTC'));
        config(['inspectra-invitations.enabled'=>true, 'app.url'=>'http://localhost', 'inspectra-commercial.enforce'=>false, 'inspectra-commercial.quota_enforce'=>false]);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        app(TenantContext::class)->clear();
        parent::tearDown();
    }

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['is_super_admin' => true])->save();
        $this->actingAs($u);
        return $u;
    }

    private function catalog(): TenantSubscriptionCatalog { return app(TenantSubscriptionCatalog::class); }
    private function policy(): SubscriptionPolicy { return app(SubscriptionPolicy::class); }

    private function published(string $slug = 'test-plan', string $interval = 'monthly', int $limit = 10, bool $allFeatures = false, array $countLimits = []): array
    {
        $p = app(PlanCatalog::class);
        $v = $p->create($slug, 'Test plan', 'Create');
        $d = app(SaasRegistry::class)->editor($v['settings']);
        $d['billing_interval'] = $interval;
        $d['price_minor'] = $interval === 'trial' ? 0 : 1000;
        foreach ($d['features'] as &$f) {
            $f['enabled'] = $allFeatures || in_array($f['key'], ['dashboard.basic', 'dashboard.advanced', 'reports.pdf'], true);
        }
        unset($f);
        foreach ($d['quotas'] as &$q) {
            if ($q['key'] === 'users.max') $q['limit'] = $limit;
            if (array_key_exists($q['key'], $countLimits)) {
                $q['mode'] = $countLimits[$q['key']] === null ? 'unlimited' : 'limited';
                $q['limit'] = $countLimits[$q['key']];
            }
        }
        unset($q);
        $v = $p->save($v['plan_id'], $v['id'], $v['edit_revision'], $d, 'Save');
        return $p->publish($v['plan_id'], $v['id'], $v['edit_revision'], 'Publish');
    }

    private function assign(string $id, int $version, string $start = self::START, string $end = self::END, string $grace = self::GRACE): array
    {
        $p = $this->catalog()->previewAssignment($id, $version, $start, $end, $grace);
        return $this->catalog()->assign($id, $version, $start, $end, $grace, 'Legacy mapping', $p['assignment']);
    }

    private function activate(string $role = 'owner', ?string $tenant = null): TenantMembership
    {
        $data = ['role' => $role];
        if ($tenant !== null) {
            $data['tenant_id'] = $tenant;
        }
        $m = TenantMembership::factory()->create($data);
        $this->actingAs($m->user);
        app(TenantContext::class)->activate($m->user, $m->tenant_id);

        return $m;
    }

    private function owner(int $limit=2, string $end=self::END): TenantMembership
    {
        $this->admin();
        $tenant = Tenant::factory()->create();
        $v = $this->published('invitation-test','monthly',$limit,true);
        $this->assign($tenant->id,$v['id'],self::START,$end,self::GRACE);
        return $this->activate('owner',$tenant->id);
    }

    private function mail(int $times=1): void
    {
        Mail::shouldReceive('raw')->times($times)->andReturnUsing(function ($body,$callback) {
            $this->assertSame(1,preg_match('~/member-invitations#([a-f0-9]{64})~',$body,$match));
            $this->tokens[]=$match[1];
            return new \stdClass();
        });
    }

    private function service(): MemberInvitations { return app(MemberInvitations::class); }
    private function row(): object { return DB::table('tenant_member_invitations')->first(); }
    private function guest(): void { auth()->logout();app(TenantContext::class)->clear(); }
    private function at(string $time): void { CarbonImmutable::setTestNow(CarbonImmutable::parse($time,'UTC')); }
    private function signup(): array
    {
        return ['name'=>'New Inspector','password'=>'LongPassword123!','password_confirmation'=>'LongPassword123!'];
    }

    public function test_invitations_default_disabled(): void
    {
        $this->owner();
        config(['inspectra-invitations.enabled'=>false]);
        Mail::shouldReceive('raw')->never();
        try {$this->service()->issue('invite@example.test','inspector');$this->fail('Disabled invitation');}
        catch (HttpException $e) {$this->assertSame(404,$e->getStatusCode());}
        $this->assertDatabaseCount('tenant_member_invitations',0);
    }

    public function test_invitation_hash_and_reservation_are_private(): void
    {
        $owner=$this->owner();
        $this->mail();
        $this->assertTrue($this->service()->issue('Invite@example.test','inspector'));
        $row=$this->row();
        $this->assertSame(hash('sha256',$this->tokens[0]),$row->token_hash);
        $this->assertSame('invite@example.test',$row->email);
        $this->assertSame('2026-12-15 00:00:00',$row->expires_at);
        $this->assertSame(1,app(SeatCapacity::class)->reserved($owner->tenant_id));
        $this->assertFalse(property_exists($this->service()->listing()[0],'token_hash'));
        $this->assertSame(2,app(UsageSnapshot::class)->current()['rows'][0]['used']);
        $this->assertDatabaseMissing('users',['email'=>'invite@example.test']);
    }

    public function test_reservation_blocks_owner_direct_create(): void
    {
        $this->owner();$this->mail();
        $this->service()->issue('invite@example.test','inspector');
        try {
            app(OwnerMembers::class)->create($this->signup()+['email'=>'other@example.test','role'=>'viewer']);
            $this->fail('Reserved seat bypass');
        } catch (ValidationException $e) {$this->assertArrayHasKey('quota',$e->errors());}
        $this->assertDatabaseMissing('users',['email'=>'other@example.test']);
    }

    public function test_reservation_blocks_platform_membership_when_quota_enforced(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','inspector');
        $this->admin();config(['inspectra-commercial.quota_enforce'=>true]);
        try {
            TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer','status'=>'active']);
            $this->fail('Reserved seat bypass');
        } catch (ValidationException $e) {$this->assertArrayHasKey('quota',$e->errors());}
        $this->assertSame(1,DB::table('tenant_memberships')->where('tenant_id',$owner->tenant_id)->count());
    }

    public function test_new_account_accepts_once_and_chooses_password(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','inspector');
        $this->guest();
        $token=$this->tokens[0];
        $this->get('/member-invitations')->assertOk()->assertHeader('Referrer-Policy','no-referrer');
        $this->assertSame('pending',$this->row()->status);
        $this->post('/member-invitations',$this->signup()+['token'=>$token])->assertRedirect('/app/login');
        $user=User::query()->where('email','invite@example.test')->firstOrFail();
        $this->assertTrue(Hash::check($this->signup()['password'],$user->password));
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseHas('tenant_memberships',['tenant_id'=>$owner->tenant_id,'user_id'=>$user->id,'role'=>'inspector','status'=>'active']);
        $this->assertDatabaseHas('tenant_member_events',['tenant_id'=>$owner->tenant_id,'actor_id'=>$user->id,'action'=>'invite_accept']);
        $this->assertSame(0,app(SeatCapacity::class)->reserved($owner->tenant_id));
        $this->post('/member-invitations',$this->signup()+['token'=>$token])->assertNotFound();
    }

    public function test_existing_user_requires_password_and_preserves_identity(): void
    {
        $owner=$this->owner();$this->mail();
        $user=User::factory()->create(['email'=>'existing@example.test','password'=>'ExistingPassword123!']);
        $oldHash=$user->password;
        $this->service()->issue($user->email,'viewer');
        $this->guest();
        try {$this->service()->accept($this->tokens[0],['password'=>'incorrect']);$this->fail('Wrong password accepted');}
        catch (ValidationException $e) {$this->assertArrayHasKey('invitation',$e->errors());}
        $this->assertSame('pending',$this->row()->status);
        $this->service()->accept($this->tokens[0],['password'=>'ExistingPassword123!']);
        $this->assertSame($oldHash,$user->fresh()->password);
        $this->assertDatabaseHas('tenant_memberships',['tenant_id'=>$owner->tenant_id,'user_id'=>$user->id,'role'=>'viewer']);
        $this->assertSame(1,User::query()->where('email',$user->email)->count());
    }

    public function test_cancel_releases_seat_and_invalidates_token(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        $this->service()->cancel($this->row()->id);
        $this->assertSame(0,app(SeatCapacity::class)->reserved($owner->tenant_id));
        $this->assertSame('cancelled',$this->row()->status);
        $this->guest();
        $this->expectException(HttpException::class);
        $this->service()->preview($this->tokens[0]);
    }

    public function test_expired_reservation_is_released_without_scheduler(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        $this->at('2026-12-15 00:00:00');
        $this->assertSame(0,app(SeatCapacity::class)->reserved($owner->tenant_id));
        app(OwnerMembers::class)->create($this->signup()+['email'=>'other@example.test','role'=>'viewer']);
        $this->guest();$this->expectException(HttpException::class);
        $this->service()->accept($this->tokens[0],$this->signup());
    }

    public function test_resend_rotates_token_without_extra_seat_or_extending_expiry(): void
    {
        $owner=$this->owner();$this->mail(2);
        $this->service()->issue('invite@example.test','viewer');
        $id=$this->row()->id;$expires=$this->row()->expires_at;
        try {$this->service()->resend($id);$this->fail('Cooldown bypass');}catch(ValidationException $e){$this->assertArrayHasKey('invitation',$e->errors());}
        $this->at('2026-12-13 00:01:01');
        $this->assertTrue($this->service()->resend($id));
        $this->assertSame($expires,$this->row()->expires_at);
        $this->assertSame(1,app(SeatCapacity::class)->reserved($owner->tenant_id));
        $this->assertNotSame($this->tokens[0],$this->tokens[1]);
        $this->assertSame(hash('sha256',$this->tokens[1]),$this->row()->token_hash);
        $this->guest();$this->expectException(HttpException::class);
        $this->service()->preview($this->tokens[0]);
    }

    public function test_failed_mail_leaves_reservation_for_cancellation(): void
    {
        $owner=$this->owner();
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Secret transport detail'));
        $this->assertFalse($this->service()->issue('invite@example.test','viewer'));
        $this->assertSame('failed',$this->row()->mail_state);
        $this->assertSame(1,app(SeatCapacity::class)->reserved($owner->tenant_id));
        $this->service()->cancel($this->row()->id);
        $this->assertSame(0,app(SeatCapacity::class)->reserved($owner->tenant_id));
    }

    public function test_duplicate_live_address_is_rejected_case_insensitively(): void
    {
        $this->owner(4);$this->mail();
        $this->service()->issue('Invite@example.test','viewer');
        $this->expectException(ValidationException::class);
        $this->service()->issue('invite@example.test','inspector');
    }

    public function test_non_owner_cannot_issue_invitation(): void
    {
        $owner=$this->owner(4);
        $this->activate('admin',$owner->tenant_id);
        Mail::shouldReceive('raw')->never();
        $this->expectException(HttpException::class);
        $this->service()->issue('invite@example.test','viewer');
    }

    public function test_cross_tenant_owner_cannot_cancel_invitation(): void
    {
        $this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        // A second mapped tenant owner must not act on an arbitrary invitation ID.
        $this->admin();$other=Tenant::factory()->create();
        $v=$this->published('other-invitation','monthly',3,true);
        $this->assign($other->id,$v['id']);$this->activate('owner',$other->id);
        try {$this->service()->cancel($this->row()->id);$this->fail('Cross-tenant cancel allowed');}
        catch(HttpException $e){$this->assertSame(404,$e->getStatusCode());}
        $this->assertSame('pending',$this->row()->status);
    }

    public function test_revoked_inviter_invalidates_acceptance(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        DB::table('tenant_memberships')->where('id',$owner->id)->update(['status'=>'inactive']);
        $this->guest();$this->expectException(HttpException::class);
        $this->service()->accept($this->tokens[0],$this->signup());
    }

    public function test_read_only_tenant_cannot_accept_before_invite_expiry(): void
    {
        $this->owner(2,'2026-12-14 00:00:00');$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        $this->guest();$this->at('2026-12-14 00:00:01');
        $this->expectException(HttpException::class);
        $this->service()->accept($this->tokens[0],$this->signup());
    }

    public function test_invitation_cannot_grant_owner_role(): void
    {
        $this->owner();
        Mail::shouldReceive('raw')->never();
        $this->expectException(ValidationException::class);
        $this->service()->issue('invite@example.test','owner');
    }

    public function test_invitation_integrity_status(): void
    {
        $this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        $this->assertSame(0,Artisan::call('inspectra:invitations:status'));
        $this->assertStringContainsString('Reserved seats: 1',Artisan::output());
        DB::table('tenant_member_invitations')->update(['status'=>'accepted']);
        $this->assertSame(1,Artisan::call('inspectra:invitations:status'));
        $this->assertStringContainsString('Invalid invitation rows: 1',Artisan::output());
    }
    public function test_cannot_accept_with_different_signed_in_account(): void
    {
        $this->owner();$this->mail();
        $user=User::factory()->create(['email'=>'existing@example.test','password'=>'ExistingPassword123!']);
        $this->service()->issue($user->email,'viewer');
        // Still authenticated as owner, not the invited existing account.
        $this->expectException(ValidationException::class);
        $this->service()->accept($this->tokens[0],['password'=>'ExistingPassword123!']);
    }

    public function test_super_admin_cannot_accept_tenant_invitation(): void
    {
        $this->owner();$this->mail();
        $user=User::factory()->create(['email'=>'admin@example.test','password'=>'ExistingPassword123!']);
        $user->forceFill(['is_super_admin'=>true])->save();
        $this->service()->issue($user->email,'viewer');
        $this->guest();
        $this->expectException(ValidationException::class);
        $this->service()->accept($this->tokens[0],['password'=>'ExistingPassword123!']);
    }

    public function test_acceptance_rechecks_capacity_if_preview_admin_consumed_seat(): void
    {
        $owner=$this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');
        // Simulates historical preview bypass; actual acceptance must fail closed.
        TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer','status'=>'active']);
        $this->guest();
        try {$this->service()->accept($this->tokens[0],$this->signup());$this->fail('Capacity bypass');}
        catch(ValidationException $e){$this->assertArrayHasKey('quota',$e->errors());}
        $this->assertDatabaseMissing('users',['email'=>'invite@example.test']);
        $this->assertSame('pending',$this->row()->status);
    }

    public function test_owner_reactivation_respects_reserved_seat(): void
    {
        $owner=$this->owner();$this->mail();
        $inactive=TenantMembership::factory()->create(['tenant_id'=>$owner->tenant_id,'role'=>'viewer','status'=>'inactive']);
        $this->service()->issue('invite@example.test','viewer');
        $this->expectException(ValidationException::class);
        app(OwnerMembers::class)->change($inactive->id,'activate');
    }

    public function test_public_acceptance_is_rate_limited_by_token(): void
    {
        $this->owner();$this->mail();
        $this->service()->issue('invite@example.test','viewer');$this->guest();
        for ($i=0;$i<5;$i++) {
            $this->post('/member-invitations',['token'=>$this->tokens[0],'password'=>'wrong'])->assertStatus(422);
        }
        $this->post('/member-invitations',['token'=>$this->tokens[0],'password'=>'wrong'])->assertStatus(429);
        $this->assertSame('pending',$this->row()->status);
    }
}
