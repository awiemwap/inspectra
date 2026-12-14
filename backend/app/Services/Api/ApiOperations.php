<?php
namespace App\Services\Api;

use Illuminate\Support\Facades\DB;

final class ApiOperations
{
    private static function canonical(mixed $v): mixed
    {
        if(!is_array($v)) return $v;
        if(!array_is_list($v)) ksort($v,SORT_STRING);
        return array_map(fn($item)=>self::canonical($item),$v);
    }
    public static function fingerprint(mixed $payload): string
    {
        return hash('sha256',json_encode(self::canonical($payload),JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION|JSON_UNESCAPED_UNICODE));
    }
    public function perform(string $key,string $action,string $subject,array $payload,callable $callback): array
    {
        if(DB::transactionLevel()<1) throw new \LogicException('API transaction required.');
        $t=app(ApiContext::class)->token();
        $key=strtolower($key);
        $hash=self::fingerprint([$action,$subject,$payload]);
        $where=['tenant_id'=>$t->tenant_id,'user_id'=>$t->user_id,'operation_id'=>$key];
        $row=DB::table('mobile_api_operations')->where($where)->lockForUpdate()->first();
        if($row){
            if(!hash_equals($row->payload_hash,$hash)) ApiFailure::fail(409,'operation_conflict');
            return ['data'=>json_decode($row->response,true,32,JSON_THROW_ON_ERROR),'replayed'=>true];
        }
        // Retain successful operation IDs; bounded per user/tenant rolling day.
        if(DB::table('mobile_api_operations')->where('tenant_id',$t->tenant_id)->where('user_id',$t->user_id)->where('created_at','>=',now('UTC')->subDay()->format('Y-m-d H:i:s'))->count()>=1000) ApiFailure::fail(429,'operation_limit');
        $result=$callback();
        DB::table('mobile_api_operations')->insert($where+['payload_hash'=>$hash,'action'=>$action,'subject_id'=>$subject,'response'=>json_encode($result,JSON_THROW_ON_ERROR),'created_at'=>ApiTokens::now()]);
        return ['data'=>$result,'replayed'=>false];
    }
}
