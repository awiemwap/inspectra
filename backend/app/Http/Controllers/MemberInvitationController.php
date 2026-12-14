<?php

namespace App\Http\Controllers;

use App\Services\Saas\MemberInvitations;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class MemberInvitationController
{
    private function page(string $token='',bool $error=false,int $status=200)
    {
        return response()->view('inspectra.member-invitation',compact('token','error'),$status)
            ->header('Cache-Control','no-store, private')->header('Referrer-Policy','no-referrer');
    }

    public function show()
    {
        abort_unless(MemberInvitations::enabled(),404);
        // The fragment is never sent to the server in GET, including in session previous URL.
        return $this->page();
    }

    public function accept(Request $request,MemberInvitations $service)
    {
        $token = $request->input('token');
        abort_unless(MemberInvitations::enabled() && is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token)===1,404);
        $key = 'member-invitation:'.hash('sha256',$token);
        abort_if(RateLimiter::tooManyAttempts($key,5),429);
        RateLimiter::hit($key,300);
        try {
            $service->accept($token,$request->only(['name','password','password_confirmation']));
        } catch (ValidationException $e) {
            // Never flash password or token through the session.
            return $this->page($token,true,422);
        }
        return redirect('/app/login')->header('Cache-Control','no-store, private')->header('Referrer-Policy','no-referrer');
    }
}
