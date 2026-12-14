<?php
namespace App\Services\Field;
use App\Models\Asset;
use App\Services\{AssetQrPayload,GeofenceResolver};
use App\Services\Saas\{CommercialGate,StorageQuota,SubscriptionPolicy};
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class FieldSettings
{
    public static function tenant(): string {return app(TenantContext::class)->id();}
    public static function defaults(): array {
        return ['patrol_enabled'=>false,'checkpoints'=>[],'min_minutes'=>10,'max_minutes'=>60,'min_gap_seconds'=>30,
            'patrol_photo'=>false,'photo_days'=>90,'announcement'=>'','announcement_enabled'=>false,'revision'=>0];
    }
    public function read(string $tenant): array {
        $r=DB::table('tenant_field_settings')->where('tenant_id',$tenant)->first();
        if(!$r)return self::defaults();
        return ['patrol_enabled'=>(bool)$r->patrol_enabled,'checkpoints'=>json_decode($r->checkpoints,true,32,JSON_THROW_ON_ERROR),
            'min_minutes'=>(int)$r->min_minutes,'max_minutes'=>(int)$r->max_minutes,'min_gap_seconds'=>(int)$r->min_gap_seconds,
            'patrol_photo'=>(bool)$r->patrol_photo,'photo_days'=>(int)$r->photo_days,'announcement'=>$r->announcement,
            'announcement_enabled'=>(bool)$r->announcement_enabled,'revision'=>(int)$r->revision];
    }
    public function manager(): bool {return app(TenantPermissions::class)->roleAllows('tenant.settings');}
    public function patrolAccess(array $p,string $op): bool {
        $svc=app(SubscriptionPolicy::class);
        foreach(['api.external','assets.core','inspections.qr','inspections.execute','inspections.geofence'] as $f)
            if(!$svc->allows($p,$f,$op))return false;
        return true;
    }
    public function canPhoto(string $tenant,array $policy): bool {
        if(!app(SubscriptionPolicy::class)->allows($policy,'inspections.execute','write'))return false;
        $q=$policy['quotas']['storage.bytes'];
        return $q['mode']==='unlimited'||(int)$q['limit']>app(StorageQuota::class)->used($tenant);
    }
    public function save(array $input,int $revision): void {
        abort_unless($this->manager(),403);
        $tenant=self::tenant();
        $d=validator($input,[
            'patrol_enabled'=>'required|boolean','checkpoints'=>'present|array|max:30',
            'checkpoints.*'=>['required','distinct:ignore_case','string','regex:/\A'.AssetQrPayload::ID_PATTERN.'\z/'],
            'min_minutes'=>'required|integer|min:1|max:480','max_minutes'=>'required|integer|min:1|max:720|gt:min_minutes',
            'min_gap_seconds'=>'required|integer|min:10|max:900','patrol_photo'=>'required|boolean','photo_days'=>'required|integer|min:1|max:3650',
            'announcement'=>'nullable|string|max:250','announcement_enabled'=>'required|boolean',
        ])->validate();
        DB::transaction(function()use($tenant,$d,$revision){
            DB::table('tenants')->where('id',$tenant)->lockForUpdate()->first();
            abort_unless($this->manager()&&self::tenant()===$tenant,403);
            $current=$this->read($tenant);
            abort_unless($current['revision']===$revision,409);
            $ids=array_values($d['checkpoints']);
            $p=app(SubscriptionPolicy::class)->forLockedQuota($tenant);
            $ids=array_map(fn($id)=>(string)Asset::query()->findOrFail($id)->id,$ids);
            abort_unless(count(array_unique($ids))===count($ids),422);
            if($d['patrol_enabled']){
                if(count($ids)<1 || (count($ids)-1)*(int)$d['min_gap_seconds'] >= (int)$d['max_minutes']*60
                    || !$this->patrolAccess($p,'write') || ($d['patrol_photo']&&!$this->canPhoto($tenant,$p)))
                    throw ValidationException::withMessages(['checkpoints'=>__('field.invalid_route')]);
                foreach($ids as $id){
                    $a=Asset::query()->where('is_active',true)->findOrFail($id);
                    $q=DB::table('asset_qr_identities')->where('tenant_id',$tenant)->where('asset_id',$a->id)->whereNull('revoked_at')->first();
                    if(!$q || !app(GeofenceResolver::class)->resolve($id))throw ValidationException::withMessages(['checkpoints'=>__('field.invalid_route')]);
                }
            }
            if($d['announcement_enabled'] && (!app(SubscriptionPolicy::class)->allows($p,'api.external','write')||trim((string)($d['announcement']??''))===''||preg_match('/[\x00-\x1F\x7F]/',(string)($d['announcement']??''))))
                throw ValidationException::withMessages(['announcement'=>__('field.invalid_announcement')]);
            $d['checkpoints']=json_encode($ids,JSON_THROW_ON_ERROR);
            $d['announcement']=trim((string)($d['announcement']??''));
            DB::table('tenant_field_settings')->updateOrInsert(['tenant_id'=>$tenant],$d+['revision'=>$revision+1,'updated_by'=>auth()->id(),'updated_at'=>now('UTC')]);
        },3);
    }
}
