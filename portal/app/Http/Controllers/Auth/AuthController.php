<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SessionTracker;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->merge(['email' => User::normalizeEmail((string) $request->input('email'))]);
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'accept_terms' => ['accepted'],
            'accept_privacy' => ['accepted'],
        ], [
            'accept_terms.accepted' => 'You must accept the terms of use.',
            'accept_privacy.accepted' => 'You must accept the privacy notice.',
        ]);

        $user = User::create([
            'name' => trim($data['first_name'].' '.$data['last_name']),
            'email' => $data['email'],
            'password' => $data['password'],
            'terms_accepted_at' => now(),
            'privacy_accepted_at' => now(),
        ]);
        $user->profile()->create(['first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'consent_at' => now()]);
        AuditLogger::record('user.registered', $user, [], $user->id);

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();
        SessionTracker::start($user, $request, alert: false);

        return redirect()->route('verification.notice');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $credentials['email'] = User::normalizeEmail($credentials['email']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            SessionTracker::failed($credentials['email'], $request);
            throw ValidationException::withMessages(['email' => 'These credentials do not match our records.']);
        }

        $user = Auth::user();
        if (! $user->isActive()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'This account is not active. Please contact the society.']);
        }

        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        SessionTracker::start($user, $request);

        if ($user->requiresMfa()) {
            return $user->hasMfa() ? redirect()->route('mfa.challenge') : redirect()->route('mfa.setup');
        }

        return redirect()->intended(route('member.dashboard'));
    }

    public function logout(Request $request)
    {
        if ($s = SessionTracker::current($request)) {
            SessionTracker::end($s, 'logout');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function verifyNotice(Request $request)
    {
        return $request->user()->hasVerifiedEmail() ? redirect()->route('member.dashboard') : view('auth.verify-email');
    }

    public function verifyEmail(Request $request, string $id, string $hash)
    {
        $user = $request->user();
        abort_unless(hash_equals((string) $user->getKey(), $id) && hash_equals(sha1($user->getEmailForVerification()), $hash), 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            AuditLogger::record('user.email_verified', $user);
        }

        return redirect()->route('member.dashboard')->with('success', 'Thank you — your email address is verified.');
    }

    public function resendVerification(Request $request)
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->user()->sendEmailVerificationNotification();
        }

        return back()->with('success', 'A new verification link has been sent to your email address.');
    }

    public function showForgot()
    {
        return view('auth.forgot-password');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => User::normalizeEmail($request->email)]);

        // Same response whether or not the account exists (no account enumeration).
        return back()->with('success', 'If an account exists for that address, a password reset link has been sent.');
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            ['email' => User::normalizeEmail($request->email)] + $request->only('password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                SessionTracker::endAllFor($user);
                AuditLogger::record('user.password_reset', $user, [], $user->id);
                event(new PasswordReset($user));
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('success', 'Your password has been reset. Please sign in.')
            : back()->withErrors(['email' => __($status)]);
    }
}
