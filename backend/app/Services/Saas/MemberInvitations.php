<?php

namespace App\Services\Saas;

use App\Models\User;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\{DB, Hash, Mail};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MemberInvitations
{
    public static function enabled(): bool { return config('inspectra-invitations.enabled') === true; }

    private function query(string $tenant)
    {
        return DB::table('tenant_member_invitations')->where('tenant_id',$tenant);
    }

    private function owner(string $tenant, int $id): bool
    {
        return DB::table('tenant_memberships as m')->join('users as u','u.id','=','m.user_id')
            ->where('m.tenant_id',$tenant)->where('m.user_id',$id)->where('m.role','owner')->where('m.status','active')
            ->whereNotNull('u.email_verified_at')->lockForUpdate()->first() !== null;
    }

    private function lockedOwner(string $tenant, bool $write): array
    {
        abort_unless(app(OwnerMembers::class)->canAccess(),403);
        abort_unless(DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first()?->status==='active',403);
        abort_unless($this->owner($tenant,(int)auth()->id()),403);
        $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
        abort_unless($policy[$write?'can_write':'can_read'],403);
        return $policy;
    }

    private function tenant(): string
    {
        abort_unless(app(OwnerMembers::class)->canAccess(),403);
        return app(TenantContext::class)->id();
    }

    private function fail(): never
    {
        throw ValidationException::withMessages(['invitation'=>__('inspectra-ui.invite_invalid')]);
    }

    private function throttle(string $tenant, string $now): void
    {
        $since = CarbonImmutable::parse($now,'UTC')->subMinute()->format(CommercialRules::FORMAT);
        if ($this->query($tenant)->where('last_attempt_at','>',$since)->limit(10)->lockForUpdate()->pluck('id')->count()>=10) $this->fail();
    }

    private function attempt(string $tenant, string $id, string $email, string $token): bool
    {
        $hash = hash('sha256',$token);
        // Use configured canonical origin, never the untrusted HTTP Host header.
        $origin = rtrim((string)config('app.url'),'/');
        $sent = false;
        try {
            if (app()->environment('production') && config('mail.default')!=='smtp') throw new \RuntimeException();
            $parts = parse_url($origin);
            if (!is_array($parts) || !in_array($parts['scheme']??null,['http','https'],true) || empty($parts['host'])
                || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
                || (app()->environment('production') && $parts['scheme'] !== 'https')) throw new \RuntimeException();
            $url = $origin.'/member-invitations#'.$token;
            $name = (string)DB::table('tenants')->where('id',$tenant)->value('name');
            $name = str_replace(["\r","\n"],' ',$name);
            $sent = Mail::raw(__('inspectra-ui.invite_mail',['url'=>$url,'tenant'=>$name],'id')."\n\n".__('inspectra-ui.invite_mail',['url'=>$url,'tenant'=>$name],'en'),
                fn ($message) => $message->to($email)->subject('INSPECTRA')) !== null;
        } catch (\Throwable $e) {
            // Do not report secret-bearing transport exception details.
        }
        $this->query($tenant)->where('id',$id)->where('token_hash',$hash)->where('status','pending')
            ->update(['mail_state'=>$sent?'sent':'failed']);
        return $sent;
    }

    /** Owner never receives the raw token, only transport acceptance status. */
    public function issue(string $email, string $role): bool
    {
        abort_unless(self::enabled(),404);
        $email = Str::lower(trim($email));
        validator(compact('email','role'),['email'=>'required|email|max:254','role'=>'required|in:'.implode(',',OwnerMembers::ROLES)])->validate();
        $tenant = $this->tenant();
        $token = bin2hex(random_bytes(32));
        $id = (string)Str::ulid();
        DB::transaction(function () use ($tenant,$id,$email,$role,$token) {
            $policy = $this->lockedOwner($tenant,true);
            $now = CommercialRules::now();
            $this->throttle($tenant,$now);
            if (app(SeatCapacity::class)->reservations($tenant)->limit(50)->lockForUpdate()->pluck('id')->count()>=50) $this->fail();
            // Do not reveal global account existence to an owner. Reject only own tenant membership.
            if (DB::table('tenant_memberships as m')->join('users as u','u.id','=','m.user_id')
                ->where('m.tenant_id',$tenant)->whereRaw('LOWER(u.email) = ?',[$email])->lockForUpdate()->first()) $this->fail();
            if (app(SeatCapacity::class)->reservations($tenant)->where('email',$email)->lockForUpdate()->first()) $this->fail();
            app(SeatCapacity::class)->assertAvailable($tenant,$policy);
            DB::table('tenant_member_invitations')->insert([
                'id'=>$id,'tenant_id'=>$tenant,'issued_by'=>auth()->id(),'email'=>$email,'role'=>$role,
                'token_hash'=>hash('sha256',$token),'status'=>'pending','mail_state'=>'pending',
                'created_at'=>$now,'last_attempt_at'=>$now,
                'expires_at'=>CarbonImmutable::parse($now,'UTC')->addHours(48)->format(CommercialRules::FORMAT),
            ]);
        },3);
        return $this->attempt($tenant,$id,$email,$token);
    }

    public function resend(string $id): bool
    {
        abort_unless(self::enabled(),404);
        $tenant = $this->tenant();
        $token = bin2hex(random_bytes(32));
        $email = DB::transaction(function () use ($tenant,$id,$token) {
            $policy = $this->lockedOwner($tenant,true);
            $row = $this->query($tenant)->where('id',$id)->lockForUpdate()->first();
            $now = CommercialRules::now();
            $this->throttle($tenant,$now);
            if (!$row || $row->status!=='pending' || $row->expires_at <= $now
                || $row->last_attempt_at > CarbonImmutable::parse($now,'UTC')->subMinute()->format(CommercialRules::FORMAT)) $this->fail();
            app(SeatCapacity::class)->assertAvailable($tenant,$policy,$id);
            // Original expiry retained; previous link is invalid even if SMTP fails.
            $this->query($tenant)->where('id',$id)->update(['token_hash'=>hash('sha256',$token),
                'issued_by'=>auth()->id(),'last_attempt_at'=>$now,'mail_state'=>'pending']);
            return $row->email;
        },3);
        return $this->attempt($tenant,$id,$email,$token);
    }

    public function cancel(string $id): void
    {
        $tenant = $this->tenant();
        DB::transaction(function () use ($tenant,$id) {
            $this->lockedOwner($tenant,false);
            $row = $this->query($tenant)->where('id',$id)->lockForUpdate()->first();
            abort_unless($row && $row->status==='pending',404);
            $this->query($tenant)->where('id',$id)->update(['status'=>'cancelled','cancelled_at'=>CommercialRules::now()]);
        },3);
    }

    public function listing(): array
    {
        $tenant = $this->tenant();
        return DB::transaction(function () use ($tenant) {
            // Existing owner page must remain available to legacy/unverified owners;
            // creation and cancellation have independent verified-owner checks.
            $policy = app(SubscriptionPolicy::class)->forCurrentTenant();
            if (!$policy['can_read']) return [];
            return $this->query($tenant)->orderByRaw('CASE WHEN status = ? AND expires_at > ? THEN 0 ELSE 1 END',['pending',CommercialRules::now()])->orderByDesc('created_at')->orderByDesc('id')
                ->limit(50)->get(['id','email','role','status','expires_at','mail_state','last_attempt_at'])->all();
        });
    }

    private function tokenRow(string $token): object
    {
        abort_unless(self::enabled() && preg_match('/^[a-f0-9]{64}$/D',$token)===1,404);
        $row = DB::table('tenant_member_invitations')->where('token_hash',hash('sha256',$token))->first();
        abort_unless($row && $row->status==='pending' && $row->expires_at > CommercialRules::now(),404);
        return $row;
    }

    private function lockedToken(string $tenant, string $token): array
    {
        $t = DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
        $row = $this->query($tenant)->where('token_hash',hash('sha256',$token))->lockForUpdate()->first();
        abort_unless($t?->status==='active' && $row && $row->status==='pending'
            && $row->expires_at > CommercialRules::now() && in_array($row->role,OwnerMembers::ROLES,true)
            && $this->owner($tenant,(int)$row->issued_by),404);
        $policy = app(SubscriptionPolicy::class)->forLockedQuota($tenant);
        abort_unless($policy['can_write'],404);
        return [$t,$row,$policy];
    }

    public function preview(string $token): string
    {
        $tenant = $this->tokenRow($token)->tenant_id;
        return DB::transaction(function () use ($tenant,$token) {
            [$t] = $this->lockedToken($tenant,$token);
            return $t->name;
        },3);
    }

    /** Possession of the emailed link + existing account password, or new self-chosen password. */
    public function accept(string $token, array $input): void
    {
        $tenant = $this->tokenRow($token)->tenant_id;
        $data = validator($input,['name'=>'nullable|string|max:120','password'=>'required|string|max:72',
            'password_confirmation'=>'nullable|string|max:72'])->validate();
        if (strlen($data['password'])>72) $this->fail();
        try {
            DB::transaction(function () use ($tenant,$token,$data) {
                [, $row,$policy] = $this->lockedToken($tenant,$token);
                app(SeatCapacity::class)->assertAvailable($tenant,$policy,$row->id);
                $matches = User::query()->whereRaw('LOWER(email) = ?',[$row->email])->lockForUpdate()->limit(2)->get();
                if ($matches->count()>1) $this->fail();
                $user = $matches->first();
                if (auth()->check() && (!$user || (string)auth()->id()!==(string)$user->id)) $this->fail();
                if ($user) {
                    if ($user->is_super_admin || !Hash::check($data['password'],$user->password)) $this->fail();
                    if (DB::table('tenant_memberships')->where('tenant_id',$tenant)->where('user_id',$user->id)->lockForUpdate()->first()) $this->fail();
                } else {
                    $new = validator($data,['name'=>'required|string|max:120','password'=>'required|string|min:12|max:72|confirmed'])->validate();
                    $user = User::create(['name'=>$new['name'],'email'=>$row->email,'password'=>$new['password']]);
                }
                // Link possession proves the invited address. Existing password/profile unchanged.
                if (!$user->email_verified_at) $user->forceFill(['email_verified_at'=>now('UTC')])->save();
                $now = CommercialRules::now();
                $id = (string)Str::ulid();
                $member = ['id'=>$id,'tenant_id'=>$tenant,'user_id'=>$user->id,'role'=>$row->role,'status'=>'active',
                    'joined_at'=>$now,'created_at'=>$now,'updated_at'=>$now];
                DB::table('tenant_memberships')->insert($member);
                DB::table('tenant_member_events')->insert(['tenant_id'=>$tenant,'membership_id'=>$id,'actor_id'=>$user->id,
                    'action'=>'invite_accept','before_snapshot'=>null,'after_snapshot'=>json_encode($member,JSON_THROW_ON_ERROR),'created_at'=>$now]);
                $this->query($tenant)->where('id',$row->id)->update(['status'=>'accepted','accepted_at'=>$now,'accepted_by'=>$user->id]);
            },3);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $this->fail();
        }
    }
}
