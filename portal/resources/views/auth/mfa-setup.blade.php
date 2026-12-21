<x-auth-card title="Two-factor authentication" :subtitle="$enabled ? 'Your account is protected with an authenticator app.' : 'Protect your account with an authenticator app.'">
    @if ($enabled)
        <p class="text-sm text-slate-700">Two-factor authentication is <strong class="text-emerald-700">on</strong>.</p>
        @unless (auth()->user()->requiresMfa())
            <form method="POST" action="{{ route('mfa.disable') }}" class="mt-6 space-y-4">
                @csrf @method('DELETE')
                <x-field name="password" type="password" label="Confirm your password to turn it off" required autocomplete="current-password" />
                <button class="btn-danger w-full">Turn off two-factor authentication</button>
            </form>
        @else
            <p class="mt-2 text-sm text-slate-500">It is required for your role and cannot be turned off.</p>
        @endunless
        <a href="{{ route('member.dashboard') }}" class="btn-secondary mt-4 w-full">Back to my account</a>
    @else
        <ol class="list-decimal space-y-3 pl-5 text-sm text-slate-700">
            <li>Install an authenticator app (for example Google Authenticator, Microsoft Authenticator or 1Password).</li>
            <li>In the app, add an account and <strong>scan this QR code</strong>:
                <div data-qr="{{ $uri }}" data-qr-alt="QR code for your authenticator app" class="mx-auto mt-3 aspect-square w-52 rounded-lg border border-slate-200 bg-white p-2 [&_svg]:h-full [&_svg]:w-full" role="img" aria-label="QR code for your authenticator app"></div>
                <details class="mt-3">
                    <summary class="cursor-pointer text-brand-700">Can't scan? Enter the setup key instead</summary>
                    <code class="mt-2 block break-all rounded-lg bg-slate-100 px-3 py-2 font-mono text-sm tracking-wider select-all">{{ trim(chunk_split($secret, 4, ' ')) }}</code>
                    <p class="mt-1 text-xs text-slate-500">Choose "time-based". On a phone you can also <a href="{{ $uri }}" class="link">open it directly in your authenticator app</a>.</p>
                </details></li>
            <li>Enter the 6-digit code the app shows.</li>
        </ol>
        <form method="POST" action="{{ route('mfa.enable') }}" class="mt-6 space-y-4">
            @csrf
            <x-field name="code" label="6-digit code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]*" maxlength="7" required />
            <button class="btn-primary w-full">Turn on two-factor authentication</button>
        </form>
    @endif
</x-auth-card>
