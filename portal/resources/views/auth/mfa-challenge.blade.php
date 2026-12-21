<x-auth-card title="Confirm it's you" subtitle="Enter the code from your authenticator app.">
    <form method="POST" action="{{ route('mfa.verify') }}" class="space-y-5">
        @csrf
        <x-field name="code" label="Authentication or recovery code" autocomplete="one-time-code" required autofocus />
        <button class="btn-primary w-full">Verify</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn-ghost w-full">Sign out</button></form>
</x-auth-card>
