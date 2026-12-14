<?php
namespace App\Http\Controllers;
use App\Services\Saas\TrialRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
final class TrialRegistrationController
{
    public function show(TrialRegistration $service) {[$version,$days]=$service->plan();return view('inspectra.trial-register',['plan'=>$version['settings']['name'],'days'=>$days]);}
    public function store(Request $request, TrialRegistration $service) {
        $user=$service->register($request->only(['name','company','email','password','password_confirmation']));
        try {$this->send($user);} catch (\Throwable $e) {report($e);}
        return redirect()->route('inspectra.trial.notice')->with('trial_email',$user->email);
    }
    public function notice() {return view('inspectra.trial-notice');}
    public function resend(Request $request) {
        $data=$request->validate(['email'=>'required|email|max:254','password'=>'required|string|max:72']);
        $user=User::query()->where('email',strtolower(trim($data['email'])))->first();
        if ($user && !$user->email_verified_at && \Illuminate\Support\Facades\Hash::check($data['password'],$user->password) && $user->requiresTrialVerification()) {
            $this->send($user);
        }
        return back()->with('sent',true);
    }
    private function send(User $user): void {
        $url=URL::temporarySignedRoute('inspectra.trial.verify',now()->addMinutes(60),['user'=>$user->id,'hash'=>sha1($user->email)]);
        Mail::raw(__('inspectra-ui.saas_verify_mail',['url'=>$url]),fn($message)=>$message->to($user->email)->subject(__('inspectra-ui.saas_verify_title')));
    }
    public function verify(User $user,string $hash) {
        abort_unless($user->requiresTrialVerification() && hash_equals(sha1($user->email),$hash),403);
        if (!$user->email_verified_at) $user->forceFill(['email_verified_at'=>now()])->save();
        return redirect('/app/login');
    }
}
