<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use App\Models\User;
use App\Services\InvalidateUserSessions;
class AuthController extends Controller {
    public function login(){return view('auth.login');}
    public function authenticate(Request $r){$data=$r->validate(['email'=>'required|email','password'=>'required']);$user=User::where('email',$data['email'])->first();if($user && Hash::check($data['password'],$user->password)){if($user->hasRole('student') && $user->registration_declined_at){$reason=$user->registration_decline_reason ?: 'No reason was provided.';return back()->withErrors(['email'=>"Your student registration was declined. Reason: {$reason}"])->onlyInput('email');}if(! $user->is_active){return back()->withErrors(['email'=>'Your account is disabled, please report to the IT office.'])->onlyInput('email');}if($user->hasRole('student') && ! $user->email_verified_at){$r->session()->put('email_verification_user_id',$user->id);return redirect()->route('register.verify-email')->with('error','Verify your email address before signing in.');}if($user->hasRole('student') && ! $user->registration_verified_at){return back()->withErrors(['email'=>'Your registration is awaiting administrator verification. Please try again after your account has been confirmed.'])->onlyInput('email');}}if(Auth::attempt($data+['is_active'=>true],$r->boolean('remember'))){$r->session()->regenerate();$user=Auth::user();$r->session()->put('active_role',$user->getRawOriginal('role'));if($user->isDualRole()){return redirect()->route('access-mode.create');}return redirect()->intended(route('dashboard'));}return back()->withErrors(['email'=>'The credentials do not match our records.'])->onlyInput('email');}
    public function forgot(){return view('auth.forgot');}
    public function emailReset(Request $r)
    {
        $r->validate(['email' => 'required|email']);

        $status = Password::sendResetLink($r->only('email'));

        // Do not report a reset as sent when Laravel throttled the request. This
        // is especially easy to hit while testing because the broker's default
        // throttle window is 60 seconds.
        if ($status === Password::RESET_THROTTLED) {
            return back()->withErrors([
                'email' => 'A reset link was already requested recently. Please wait a minute and try again.',
            ])->withInput($r->only('email'));
        }

        return back()->with('success', 'If an account matches that email address, a password reset link has been sent.');
    }
    public function reset(Request $r, string $token){return view('auth.reset-password',['token'=>$token,'email'=>$r->query('email')]);}
    public function updatePassword(Request $r, InvalidateUserSessions $invalidateSessions)
    {
        $data = $r->validate(['token' => 'required', 'email' => 'required|email', 'password' => 'required|string|min:8|confirmed']);
        $status = Password::reset($data, function (User $user, string $password) use ($invalidateSessions) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            $invalidateSessions($user);
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', __($status))
            : back()->withErrors(['email' => __($status)])->withInput($r->only('email'));
    }
    public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('login');}
}
