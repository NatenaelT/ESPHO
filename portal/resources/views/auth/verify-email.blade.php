<x-auth-card title="Verify your email" subtitle="One more step before you continue.">
    <p class="text-sm text-slate-700">We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Click the link in that email to continue. It may take a minute to arrive; check your spam folder too.</p>
    <form method="POST" action="{{ route('verification.send') }}" class="mt-6">@csrf<button class="btn-primary w-full">Resend verification email</button></form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-ghost w-full">Sign out</button></form>
</x-auth-card>
