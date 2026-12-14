<?php
namespace App\Services\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ApiFailure extends \RuntimeException
{
    public function __construct(public readonly int $status,public readonly string $errorCode,public readonly array $details=[])
    {
        parent::__construct($errorCode);
    }
    public static function fail(int $status,string $code,array $details=[]): never {throw new self($status,$code,$details);}
    public static function response(\Throwable $e): ?JsonResponse
    {
        $headers=['Cache-Control'=>'no-store, private'];
        if($e instanceof self) return response()->json(['error'=>['code'=>$e->errorCode,'details'=>(object)$e->details]],$e->status,$headers);
        if($e instanceof ValidationException) {
            $code=isset($e->errors()['quota'])?'quota_exceeded':'validation_failed';
            return response()->json(['error'=>['code'=>$code,'details'=>(object)$e->errors()]],$code==='quota_exceeded'?409:422,$headers);
        }
        if($e instanceof ModelNotFoundException) $status=404;
        elseif($e instanceof AuthorizationException) $status=403;
        elseif($e instanceof \Illuminate\Auth\AuthenticationException) $status=401;
        elseif($e instanceof HttpExceptionInterface) {$status=$e->getStatusCode();$headers+=$e->getHeaders();}
        else return null;
        $code=match($status){400=>'bad_request',401=>'unauthenticated',403=>'forbidden',404=>'not_found',405=>'method_not_allowed',409=>'conflict',413=>'payload_too_large',422=>'validation_failed',429=>'rate_limited',503=>'unavailable',default=>'request_failed'};
        return response()->json(['error'=>['code'=>$code,'details'=>(object)[]]],$status,$headers);
    }
}
