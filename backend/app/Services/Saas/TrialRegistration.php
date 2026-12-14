<?php
namespace App\Services\Saas;
use App\Models\{Tenant,User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class TrialRegistration
{
    public function plan(): array
    {
        abort_unless(config('inspectra-commercial.registration') === true,404);
        foreach (['enforce','quota_enforce','storage_enforce'] as $flag) abort_unless(config('inspectra-commercial.'.$flag) === true,503);
        $id = filter_var(config('inspectra-commercial.trial_version'),FILTER_VALIDATE_INT);
        $days = filter_var(config('inspectra-commercial.trial_days'),FILTER_VALIDATE_INT);
        abort_unless($id > 0 && $days >= 1 && $days <= 90,503);
        $v = app(SubscriptionPolicy::class)->version($id);
        $s = $v['settings'];
        abort_unless($s['billing_interval']==='trial' && $s['price_minor']===0 && $s['feature_flags']['dashboard.basic']
            && ($s['quota_limits']['users.max']['mode']==='unlimited' || $s['quota_limits']['users.max']['limit']>=1),503);
        return [$v,$days];
    }
    /** New accounts only. Existing accounts are never linked by email. */
    public function register(array $input): User
    {
        abort_if(auth()->check(),403);
        $data = validator($input,['name'=>'required|string|max:120','company'=>'required|string|max:120','email'=>'required|string|email|max:254','password'=>'required|string|min:12|max:72|confirmed'])->validate();
        if (strlen($data['password']) > 72) throw ValidationException::withMessages(['password'=>__('inspectra-ui.saas_registration_invalid')]);
        $email = Str::lower(trim($data['email']));
        try {
            return DB::transaction(function () use ($data,$email) {
                [$v,$days] = $this->plan();
                if (User::query()->whereRaw('LOWER(email) = ?',[$email])->exists()) throw ValidationException::withMessages(['email'=>__('inspectra-ui.saas_registration_invalid')]);
                $user = User::query()->create(['name'=>$data['name'],'email'=>$email,'password'=>$data['password']]);
                $user->forceFill(['trial_verification_required'=>true])->save();
                $tenant = Tenant::query()->create(['name'=>$data['company'],'slug'=>'trial-'.strtolower((string)Str::ulid())]);
                $now = CarbonImmutable::now('UTC');
                $start = $now->format(CommercialRules::FORMAT);$end = $now->addDays($days)->format(CommercialRules::FORMAT);
                $sub = ['tenant_id'=>$tenant->id,'plan_version_id'=>$v['id'],'state'=>'trial','base_state'=>'trial','source'=>'self_registration','revision'=>0]+CommercialRules::window($start,$end);
                $id = DB::table('tenant_subscriptions')->insertGetId($sub+['updated_at'=>$start]);
                DB::table('tenant_memberships')->insert(['id'=>(string)Str::ulid(),'tenant_id'=>$tenant->id,'user_id'=>$user->id,'role'=>'owner','status'=>'active','joined_at'=>$start,'created_at'=>$start,'updated_at'=>$start]);
                DB::table('tenant_subscription_events')->insert(['tenant_id'=>$tenant->id,'subscription_id'=>$id,'actor_id'=>$user->id,'action'=>'assign','reason'=>'Self-service trial registration','revision'=>0,'before_snapshot'=>null,'after_snapshot'=>json_encode(['id'=>(int)$id]+$sub,JSON_THROW_ON_ERROR),'created_at'=>$start]);
                return $user;
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            throw ValidationException::withMessages(['email'=>__('inspectra-ui.saas_registration_invalid')]);
        }
    }
}
