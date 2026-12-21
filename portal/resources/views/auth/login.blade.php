<x-auth-card title="Sign in" subtitle="Access your membership account.">
    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf
        <x-field name="email" type="email" label="Email address" required autocomplete="email" autofocus />
        <x-field name="password" type="password" label="Password" required autocomplete="current-password" />
        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300"> Remember me</label>
            <a href="{{ route('password.request') }}" class="link text-sm">Forgot password?</a>
        </div>
        <button class="btn-primary w-full">Sign in</button>
    </form>
    <x-slot:footer>New to the society? <a href="{{ route('register') }}" class="link">Create an account</a></x-slot:footer>
</x-auth-card>
