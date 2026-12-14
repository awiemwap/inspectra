<?php
namespace App\Services\Saas;

use App\Models\User;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Owner-only operations; all mutations serialize on the existing quota lock. */
final class OwnerMembers
{
    public const ROLES = ['admin','supervisor','inspector','viewer'];
    public function canAccess(): bool { return app(TenantPermissions::class)->roleAllows('subscription.manage'); }
    private function tenant(): string { abort_unless($this->canAccess(),403); return app(TenantContext::class)->id(); }
    private function mutate(callable $action): mixed
    {
        $tenant = $this->tenant();
        return DB::transaction(function () use ($tenant,$action) {
            $row = DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            $actor = DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('user_id',auth()->id())->lockForUpdate()->first();
            abort_unless($row?->status === 'active' && $actor?->role === 'owner' && $actor?->status === 'active',403);
            $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            abort_unless($policy['can_write'],403);
            return $action($tenant,$policy);
        });
    }
    private function capacity(string $tenant,array $policy): void
    {
        $quota=$policy['quotas']['users.max'];
        if ($quota['mode']==='unlimited') return;
        $used=DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('status','active')->orderBy('id')->limit(max(1,$quota['limit']))->lockForUpdate()->pluck('id')->count();
        if ($used >= $quota['limit']) throw ValidationException::withMessages(['quota'=>__('inspectra-ui.saas_quota_exceeded',['resource'=>__('inspectra-ui.saas_q_users'),'limit'=>$quota['limit']])]);
    }
    private function audit(string $tenant,string $id,string $action,?object $before,?object $after): void
    {
        DB::table('tenant_member_events')->insert(['tenant_id'=>$tenant,'membership_id'=>$id,'actor_id'=>auth()->id(),'action'=>$action,'before_snapshot'=>$before?json_encode($before,JSON_THROW_ON_ERROR):null,'after_snapshot'=>$after?json_encode($after,JSON_THROW_ON_ERROR):null,'created_at'=>now()]);
    }
    public function listing(): array
    {
        $tenant=$this->tenant();
        $policy=app(SubscriptionPolicy::class)->forCurrentTenant();
        return ['members'=>DB::table('tenant_memberships as m')->join('users as u','u.id','=','m.user_id')->where('m.tenant_id',$tenant)->select('m.id','m.role','m.status','u.name','u.email')->orderBy('u.name')->get(), 'quota'=>$policy['quotas']['users.max'],'used'=>DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('status','active')->count(),'writable'=>$policy['can_write']];
    }
    public function create(array $input): string
    {
        $data=validator($input,['name'=>'required|string|max:120','email'=>'required|email|max:254','role'=>'required|in:'.implode(',',self::ROLES),'password'=>'required|string|min:12|max:72|confirmed'])->validate();
        if(strlen($data['password'])>72) throw ValidationException::withMessages(['password'=>__('inspectra-ui.saas_registration_invalid')]);
        try { return $this->mutate(function($tenant,$policy) use ($data) {
            $this->capacity($tenant,$policy);
            $email=Str::lower(trim($data['email']));
            if(User::query()->whereRaw('LOWER(email) = ?',[$email])->exists()) throw ValidationException::withMessages(['email'=>__('inspectra-ui.saas_registration_invalid')]);
            $user=User::create(['name'=>$data['name'],'email'=>$email,'password'=>$data['password']]);
            $id=(string)Str::ulid();
            $row=['id'=>$id,'tenant_id'=>$tenant,'user_id'=>$user->id,'role'=>$data['role'],'status'=>'active','joined_at'=>now(),'created_at'=>now(),'updated_at'=>now()];
            DB::table('tenant_memberships')->insert($row);
            $this->audit($tenant,$id,'create',null,(object)$row);
            return $id;
        }); } catch (\Illuminate\Database\UniqueConstraintViolationException $e) { throw ValidationException::withMessages(['email'=>__('inspectra-ui.saas_registration_invalid')]); }
    }
    public function change(string $id,string $action,?string $role=null): void
    {
        abort_unless(in_array($action,['activate','deactivate','remove','role'],true),422);
        $this->mutate(function($tenant,$policy) use ($id,$action,$role) {
            $q=DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('id',$id);
            $before=$q->lockForUpdate()->first();
            abort_unless($before && $before->role!=='owner' && (string)$before->user_id!==(string)auth()->id(),403);
            if($action==='remove') { $q->delete(); $this->audit($tenant,$id,$action,$before,null); return; }
            if($action==='role') { abort_unless(in_array($role,self::ROLES,true),422); $update=['role'=>$role]; }
            else { $status=$action==='activate'?'active':'inactive'; if($before->status===$status)return; if($status==='active')$this->capacity($tenant,$policy); $update=['status'=>$status]; if($status==='active'&&!$before->joined_at)$update['joined_at']=now(); }
            $q->update($update+['updated_at'=>now()]);
            $this->audit($tenant,$id,$action,$before,$q->first());
        });
    }
}
