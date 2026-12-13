<?php
namespace App\Services;
use App\Tenancy\{TenantContext,TenantPermissions};
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Support\Str;
final class FindingActionTemplates {
 private function query(string $operation='read'){app(TenantPermissions::class)->authorize('inspections.verify', $operation); app(\App\Services\Saas\CommercialGate::class)->authorize('findings.corrective', $operation);return DB::table('finding_action_templates')->where('tenant_id',app(TenantContext::class)->id());}
 public function listing(bool $activeOnly=true,string $search=''): array {return $this->query()->when($activeOnly,fn($q)=>$q->where('is_active',true))->when($search!=='',fn($q)=>$q->where(fn($q)=>$q->where('code','like','%'.$search.'%')->orWhere('name','like','%'.$search.'%')))->orderBy('name')->get()->all();}
 public function get(string $id,bool $activeOnly=true): object {$r=$this->query()->where('id',$id)->when($activeOnly,fn($q)=>$q->where('is_active',true))->first();abort_unless($r,404);return $r;}
 public function content(string $id): array {return json_decode($this->get($id)->content,true,512,JSON_THROW_ON_ERROR);}
 public function save(?string $id,int $revision,array $input): string {
 $this->query('write');$data=[];$rules=['code'=>'required|string|max:50|regex:/^[A-Z0-9_-]+$/','name'=>'required|string|max:150','is_active'=>'required|boolean'];foreach(FindingActionPlanning::FIELDS as $f)$rules[$f]='required|string|max:2000';foreach($rules as $f=>$rule){$v=$input[$f]??null;$data[$f]=is_string($v)?trim($v):$v;}$data=Validator::make($data,$rules)->validate();
 return DB::transaction(function()use($id,$revision,$data){$q=$this->query('write');$row=$id===null?null:(clone $q)->where('id',$id)->lockForUpdate()->first();abort_unless($id===null?$revision===0:($row&&(int)$row->revision===$revision),409,'Template changed or unavailable.');$duplicate=(clone $q)->where('code',$data['code'])->when($id!==null,fn($q)=>$q->where('id','<>',$id))->exists();if($duplicate)throw \Illuminate\Validation\ValidationException::withMessages(['code'=>'Code already exists.']);$values=['code'=>$data['code'],'name'=>$data['name'],'is_active'=>$data['is_active'],'content'=>json_encode(array_intersect_key($data,array_flip(FindingActionPlanning::FIELDS)),JSON_THROW_ON_ERROR),'revision'=>$revision+1,'updated_by'=>auth()->id(),'updated_at'=>now('UTC')];if($id===null){$id=(string)Str::ulid();DB::table('finding_action_templates')->insert($values+['id'=>$id,'tenant_id'=>app(TenantContext::class)->id(),'created_at'=>now('UTC')]);}else{$q->where('id',$id)->update($values);}return $id;},3);
 }
}
