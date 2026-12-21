<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MfaController extends Controller
{
    public function setup(Request $request)
    {
        $user = $request->user();
        if ($user->hasMfa()) {
            return view('auth.mfa-setup', ['enabled' => true]);
        }
        $secret = $request->session()->get('mfa_pending_secret') ?? Totp::generateSecret();
        $request->session()->put('mfa_pending_secret', $secret);

        return view('auth.mfa-setup', [
            'enabled' => false,
            'secret' => $secret,
            'uri' => Totp::uri($secret, $user->email, config('society.short_name')),
        ]);
    }

    public function enable(Request $request)
    {
        $request->validate(['code' => ['required', 'string']]);
        $secret = $request->session()->get('mfa_pending_secret');
        if (! $secret || ! Totp::verify($secret, $request->code)) {
            throw ValidationException::withMessages(['code' => 'That code is not valid. Check your authenticator app and try again.']);
        }
        $codes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(5).'-'.Str::random(5)))->all();
        $user = $request->user();
        $user->forceFill([
            'mfa_secret' => $secret,
            'mfa_enabled_at' => now(),
            'mfa_recovery_codes' => array_map(fn ($c) => Hash::make($c), $codes),
        ])->save();
        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_passed_for', $user->id);
        AuditLogger::record('user.mfa_enabled', $user);

        return view('auth.mfa-recovery', ['codes' => $codes]);
    }

    public function disable(Request $request)
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        if ($user->requiresMfa()) {
            return back()->withErrors(['password' => 'Two-factor authentication is mandatory for your role.']);
        }
        $user->forceFill(['mfa_secret' => null, 'mfa_enabled_at' => null, 'mfa_recovery_codes' => null])->save();
        AuditLogger::record('user.mfa_disabled', $user);

        return redirect()->route('mfa.setup')->with('success', 'Two-factor authentication has been turned off.');
    }

    public function challenge(Request $request)
    {
        if (! $request->user()->hasMfa()) {
            return redirect()->route('mfa.setup');
        }

        return view('auth.mfa-challenge');
    }

    public function verify(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = $request->user();
        $code = trim($request->code);
        $ok = Totp::verify($user->mfa_secret, $code);

        if (! $ok && str_contains($code, '-')) {
            $codes = $user->mfa_recovery_codes ?? [];
            foreach ($codes as $i => $hash) {
                if (Hash::check(strtoupper($code), $hash)) {
                    unset($codes[$i]);
                    $user->forceFill(['mfa_recovery_codes' => array_values($codes)])->save();
                    AuditLogger::record('user.mfa_recovery_code_used', $user);
                    $ok = true;
                    break;
                }
            }
        }

        if (! $ok) {
            AuditLogger::record('user.mfa_failed', $user);
            throw ValidationException::withMessages(['code' => 'Invalid authentication code.']);
        }

        $request->session()->regenerate();
        $request->session()->put('mfa_passed_for', $user->id);

        return redirect()->intended(route('admin.dashboard'));
    }
}
