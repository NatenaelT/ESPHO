<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Privileged roles must enrol in MFA and pass the challenge in this session. */
class EnsureMfa
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->requiresMfa()) {
            return $next($request);
        }
        if (! $user->hasMfa()) {
            return redirect()->route('mfa.setup')->with('status', 'Your role requires two-factor authentication. Please set it up to continue.');
        }
        if ($request->session()->get('mfa_passed_for') !== $user->id) {
            $request->session()->put('url.intended', $request->fullUrl());

            return redirect()->route('mfa.challenge');
        }

        return $next($request);
    }
}
