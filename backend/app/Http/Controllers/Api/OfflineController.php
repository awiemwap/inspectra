<?php
namespace App\Http\Controllers\Api;
use App\Services\Api\ApiFailure;
use App\Services\Field\OfflineReports;
use Illuminate\Http\Request;

final class OfflineController {
    private function input(Request $r,array $rules): array {
        if(!$r->isJson())ApiFailure::fail(415,'json_required');
        if(strlen($r->getContent())>4800000)ApiFailure::fail(413,'payload_too_large');
        return validator($r->json()->all(),$rules)->validate();
    }
    public function prepare(Request $r): array {
        $d=$this->input($r,['request_id'=>'required|uuid','kind'=>'required|in:inspection,patrol',
            'task_id'=>'required_if:kind,inspection|nullable|ulid']);
        return ['data'=>app(OfflineReports::class)->prepare($d)];
    }
    public function sync(Request $r,string $tenant,string $permit): array {
        $d=$this->input($r,[
            'started_at'=>'required|string|max:32','finished_at'=>'required|string|max:32',
            'checks'=>'required|array|min:1|max:30','checks.*'=>'required|array:qr,captured_at,sample,image',
            'checks.*.qr'=>'required|string|max:512','checks.*.captured_at'=>'required|string|max:32',
            'checks.*.sample'=>'nullable|array:latitude,longitude,accuracy_meters,captured_at,is_mock_location',
            'checks.*.image'=>'nullable|string|max:133400','answers'=>'present|array|max:100']);
        return ['data'=>app(OfflineReports::class)->sync($permit,$d)];
    }
    public function status(string $tenant,string $permit): array {return ['data'=>app(OfflineReports::class)->status($permit)];}
    public function cancel(string $tenant,string $permit): array {return ['data'=>app(OfflineReports::class)->cancel($permit)];}
}
