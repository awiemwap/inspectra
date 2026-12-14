<?php

namespace Tests\Feature;

use App\Models\{Tenant, TenantMembership, User};
use App\Services\Saas\{BillingService, BillingTerms, PlanCatalog, SaasRegistry, SubscriptionPolicy, TenantSubscriptionCatalog, UsageSnapshot};
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{Artisan, DB};
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

final class BillingTest extends TestCase
{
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
        config(['inspectra-billing.enabled'=>true, 'inspectra-billing.payee'=>'Test bank account only', 'inspectra-billing.currency'=>'IDR', 'app.url'=>'http://localhost', 'inspectra-commercial.enforce'=>false, 'inspectra-commercial.quota_enforce'=>false]);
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

    private function billing(): BillingService {return app(BillingService::class);}
    private function fixture(string $interval='monthly',string $end=self::END): array
    {
        $admin=$this->admin();
        $tenant=Tenant::factory()->create();
        $current=$this->published('current-plan-'.strtolower((string)Str::ulid()),$interval,5,true);
        $paid=$interval==='trial'?$this->published('paid-plan-'.strtolower((string)Str::ulid()),'monthly',5,true):$current;
        $this->assign($tenant->id,$current['id'],self::START,$end,max(self::GRACE,$end));
        $owner=$this->activate('owner',$tenant->id);
        return [$admin,$owner,$paid,$current];
    }
    private function asOwner(TenantMembership $m): void
    {
        $this->actingAs($m->user); app(TenantContext::class)->activate($m->user,$m->tenant_id);
    }
    private function order(array $plan,?string $key=null,int $revision=0): string
    {
        return $this->billing()->create($plan['id'],$revision,$key??(string)Str::ulid(),true);
    }
    private function submitted(array $plan,string $ref='BANK-REF-001'): string
    {
        $id=$this->order($plan);$this->billing()->submit($id,$ref,0);return $id;
    }
    private function approve(string $id,string $ref='BANK-REF-001',mixed $amount=1000,string $currency='IDR',bool $verified=true): void
    {
        $this->billing()->approve($id,1,$amount,$currency,$ref,$verified,'Confirmed in bank statement');
    }
    private function row(string $id): object {return DB::table('billing_invoices')->where('id',$id)->first();}
    private function sub(TenantMembership $m): object {return DB::table('tenant_subscriptions')->where('tenant_id',$m->tenant_id)->first();}
    private function rejects(callable $callback): void
    {
        try {$callback();$this->fail('Expected validation rejection');}catch(ValidationException $e){$this->assertNotEmpty($e->errors());}
    }

    public function test_disabled_billing_does_not_create_invoice(): void
    {
        [,,$plan]=$this->fixture();config(['inspectra-billing.enabled'=>false]);
        $this->rejects(fn()=>$this->order($plan));$this->assertDatabaseCount('billing_invoices',0);
    }
    public function test_order_snapshots_server_price_and_is_idempotent(): void
    {
        [,,$plan]=$this->fixture();$key=(string)Str::ulid();$id=$this->order($plan,$key);
        $this->assertSame($id,$this->order($plan,$key));
        $this->assertSame(1000,(int)$this->row($id)->amount_minor);
        $this->assertSame('Test bank account only',$this->row($id)->payee_snapshot);
        $this->assertDatabaseCount('billing_invoices',1);$this->assertDatabaseCount('billing_invoice_events',1);
    }
    public function test_second_open_order_rejected_and_cancellation_releases_slot(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        $this->rejects(fn()=>$this->order($plan));$this->billing()->cancel($id,0);
        $this->assertSame('cancelled',$this->row($id)->status);
        $this->assertNotSame($id,$this->order($plan));
    }
    public function test_no_unconfirmed_or_stale_order(): void
    {
        [,,$plan]=$this->fixture();
        $this->rejects(fn()=>$this->billing()->create($plan['id'],0,(string)Str::ulid(),false));
        $this->rejects(fn()=>$this->order($plan,null,1));
        $this->assertDatabaseCount('billing_invoices',0);
    }
    public function test_currency_mismatch_blocks_order(): void
    {
        [,,$plan]=$this->fixture();config(['inspectra-billing.currency'=>'USD']);
        $this->rejects(fn()=>$this->order($plan));$this->assertDatabaseCount('billing_invoices',0);
    }
    public function test_non_owner_cannot_order(): void
    {
        [, $owner,$plan]=$this->fixture();$this->activate('admin',$owner->tenant_id);
        $this->expectException(HttpException::class);$this->order($plan);
    }
    public function test_owner_cannot_submit_a_foreign_invoice(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        $this->fixture();$this->expectException(HttpException::class);$this->billing()->submit($id,'REF123',0);
    }
    public function test_expired_invoice_must_be_cancelled(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-20 00:00:00','UTC'));
        $this->rejects(fn()=>$this->billing()->submit($id,'REF123',0));
        $this->billing()->cancel($id,0);$this->assertSame('cancelled',$this->row($id)->status);
    }
    public function test_upload_does_not_activate_subscription(): void
    {
        [, $owner,$plan]=$this->fixture('trial');$id=$this->submitted($plan);
        $this->assertSame('review',$this->row($id)->status);$this->assertSame('trial',$this->sub($owner)->state);
        $this->assertDatabaseCount('billing_verified_payments',0);
        $this->rejects(fn()=>$this->billing()->cancel($id,1));
    }
    public function test_owner_cannot_approve_payment(): void
    {
        [,,$plan]=$this->fixture();$id=$this->submitted($plan);
        $this->expectException(HttpException::class);$this->approve($id);
    }
    public function test_verification_requires_independent_exact_matching_values(): void
    {
        [$admin,,$plan]=$this->fixture();$id=$this->submitted($plan);$this->actingAs($admin);
        $this->rejects(fn()=>$this->approve($id,'BANK-REF-001',999));
        $this->rejects(fn()=>$this->approve($id,'BANK-REF-001',1000,'USD'));
        $this->rejects(fn()=>$this->approve($id,'OTHER-REF'));
        $this->rejects(fn()=>$this->approve($id,'BANK-REF-001',1000,'IDR',false));
        $this->assertSame('review',$this->row($id)->status);$this->assertDatabaseCount('billing_verified_payments',0);
    }
    public function test_trial_conversion_activates_exactly_once_and_both_audits_pass(): void
    {
        [$admin,$owner,$plan]=$this->fixture('trial');$id=$this->submitted($plan);$this->actingAs($admin);
        $this->approve($id);$this->approve($id);
        $s=$this->sub($owner);$this->assertSame('active',$s->state);$this->assertSame('manual_payment',$s->source);
        $this->assertSame('2027-01-13 00:00:00',$s->ends_at);$this->assertSame(1,(int)$s->revision);
        $this->assertSame('paid',$this->row($id)->status);
        $this->assertDatabaseCount('billing_verified_payments',1);$this->assertDatabaseCount('tenant_subscription_events',2);
        $this->assertSame(0,Artisan::call('inspectra:audit-billing'));$this->assertSame(0,Artisan::call('inspectra:audit-saas-subscriptions'));
    }
    public function test_live_renewal_preserves_existing_period_and_adds_month(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->submitted($plan);$this->actingAs($admin);$this->approve($id);
        $this->assertSame(self::START,$this->sub($owner)->starts_at);$this->assertSame('2027-02-01 00:00:00',$this->sub($owner)->ends_at);
        $this->rejects(fn()=>$this->catalog()->transition($owner->tenant_id,1,'extend','No unpaid extension',['ends_at'=>'2027-03-01 00:00:00','grace_ends_at'=>'2027-03-01 00:00:00']));
    }
    public function test_trial_to_yearly_after_expiry_and_month_end_math(): void
    {
        [$admin,$owner]=$this->fixture('trial','2026-12-10 00:00:00');
        $this->actingAs($admin);$year=$this->published('yearly-test','yearly',5,true);
        $this->asOwner($owner);$id=$this->submitted($year);
        $this->actingAs($admin);$this->approve($id);
        $this->assertSame('2027-12-13 00:00:00',$this->sub($owner)->ends_at);
        $before=\App\Services\Saas\CommercialRules::subscriptionSnapshot($this->sub($owner));
        $before['ends_at']='2028-02-29 00:00:00';$before['grace_ends_at']=$before['ends_at'];
        $this->assertSame('2029-02-28 00:00:00',BillingTerms::period($before,$year,'2028-01-31 00:00:00')['ends_at']);
    }
    public function test_live_paid_plan_change_is_rejected_but_expired_change_allowed(): void
    {
        [$admin,$owner]=$this->fixture();$this->actingAs($admin);$other=$this->published('other-plan','yearly',5,true);
        $this->asOwner($owner);$this->rejects(fn()=>$this->order($other));
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-10 00:00:00','UTC'));
        $id=$this->submitted($other);$this->actingAs($admin);$this->approve($id);
        $this->assertSame($other['id'],(int)$this->sub($owner)->plan_version_id);
        $this->assertSame('2028-01-10 00:00:00',$this->sub($owner)->ends_at);
    }
    public function test_repeated_bank_reference_cannot_pay_another_tenant(): void
    {
        [$admin,,$plan]=$this->fixture();$a=$this->submitted($plan);$this->actingAs($admin);$this->approve($a);
        [$admin2,$owner2,$plan2]=$this->fixture();$b=$this->submitted($plan2);$this->actingAs($admin2);
        $this->rejects(fn()=>$this->approve($b));$this->assertSame('review',$this->row($b)->status);
        $this->assertSame(0,(int)$this->sub($owner2)->revision);$this->assertDatabaseCount('billing_verified_payments',1);
    }
    public function test_stale_subscription_rejects_approval_and_rolls_back_payment(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->submitted($plan);$this->actingAs($admin);
        $this->catalog()->transition($owner->tenant_id,0,'extend','External adjustment',['ends_at'=>'2027-01-02 00:00:00','grace_ends_at'=>self::GRACE]);
        $this->rejects(fn()=>$this->approve($id));$this->assertDatabaseCount('billing_verified_payments',0);
        $this->assertSame('review',$this->row($id)->status);$this->billing()->reject($id,1,'Stale invoice');
        $this->assertSame('rejected',$this->row($id)->status);$this->assertSame(0,Artisan::call('inspectra:audit-billing'));
    }
    public function test_manual_activation_requires_verified_payment_inside_transaction(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->submitted($plan);$this->actingAs($admin);
        $this->rejects(fn()=>DB::transaction(fn()=>$this->catalog()->applyVerifiedPayment($owner->tenant_id,$id)));
        $this->assertSame(0,(int)$this->sub($owner)->revision);
    }
    public function test_invalid_proof_is_rejected_without_submission(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        $file=UploadedFile::fake()->createWithContent('proof.png','not a valid image');
        $this->rejects(fn()=>$this->billing()->submit($id,'BANK-REF-001',0,$file));
        $this->assertDatabaseCount('billing_submissions',0);
    }
    public function test_private_valid_png_download_and_cross_tenant_denial(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->order($plan);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aF5sAAAAASUVORK5CYII=');
        $file=UploadedFile::fake()->createWithContent('proof.png',$png);
        $this->billing()->submit($id,'BANK-REF-001',0,$file);
        $response=$this->billing()->download($id);
        $this->assertSame($png,$response->getContent());$this->assertStringContainsString('attachment',$response->headers->get('content-disposition'));
        $this->actingAs($admin);$this->assertSame($png,$this->billing()->download($id,true)->getContent());
        $this->fixture();$this->expectException(HttpException::class);$this->billing()->download($id);
    }
    public function test_tampered_snapshot_detected_by_billing_audit(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        DB::table('billing_invoices')->where('id',$id)->update(['amount_minor'=>999]);
        $this->assertSame(1,Artisan::call('inspectra:audit-billing'));
    }
    public function test_rejected_payment_requires_reason_and_new_order(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->submitted($plan);$this->actingAs($admin);
        $this->rejects(fn()=>$this->billing()->reject($id,1,''));
        $this->billing()->reject($id,1,'No matching payment');
        $this->assertSame('rejected',$this->row($id)->status);
        $this->asOwner($owner);$this->assertNotSame($id,$this->order($plan));
    }
    public function test_tenant_order_listing_has_only_own_invoices(): void
    {
        [,,$plan]=$this->fixture();$this->order($plan);
        [,,$other]=$this->fixture();$id=$this->order($other);
        $data=$this->billing()->listing();
        $this->assertCount(1,$data['invoices']);$this->assertSame($id,$data['invoices']->first()->id);
    }
    public function test_owner_page_and_platform_review_page_are_registered(): void
    {
        [$admin,$owner,$plan]=$this->fixture();
        $this->order($plan);
        $this->actingAs($owner->user)->get('/app/'.$owner->tenant_id.'/billing')->assertOk();
        $this->actingAs($admin)->get('/admin/billing-payments')->assertOk();
    }

    public function test_native_submission_route_and_private_post_only_evidence(): void
    {
        [, $owner,$plan]=$this->fixture();$id=$this->order($plan);
        $root='/app/'.$owner->tenant_id.'/billing/'.$id;
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aF5sAAAAASUVORK5CYII=');
        $this->post($root.'/submit',['reference'=>'BANK-REF-001','revision'=>'0','proof'=>UploadedFile::fake()->createWithContent('proof.png',$png)])->assertRedirect('/app/'.$owner->tenant_id.'/billing');
        $this->assertSame('review',$this->row($id)->status);
        $this->post($root.'/proof')->assertOk()->assertHeader('Content-Type','application/octet-stream');
        $this->get($root.'/proof')->assertStatus(405);
    }

    public function test_existing_invoice_remains_reviewable_when_new_orders_disabled(): void
    {
        [$admin,$owner,$plan]=$this->fixture();$id=$this->order($plan);
        config(['inspectra-billing.enabled'=>false]);
        $this->billing()->submit($id,'BANK-REF-001',0);$this->actingAs($admin);$this->approve($id);
        $this->assertSame('paid',$this->row($id)->status);
    }

    public function test_payee_snapshot_tampering_is_detected_before_submission(): void
    {
        [,,$plan]=$this->fixture();$id=$this->order($plan);
        DB::table('billing_invoices')->where('id',$id)->update(['payee_snapshot'=>'Modified instructions']);
        $this->rejects(fn()=>$this->billing()->submit($id,'BANK-REF-001',0));
        $this->assertSame(1,Artisan::call('inspectra:audit-billing'));
    }
}
