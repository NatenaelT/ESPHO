<x-auth-card title="Reset your password" subtitle="We'll email you a secure reset link.">
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf
        <x-field name="email" type="email" label="Email address" required autocomplete="email" />
        <button class="btn-primary w-full">Send reset link</button>
    </form>
    <x-slot:footer><a href="{{ route('login') }}" class="link">Back to sign in</a></x-slot:footer>
</x-auth-card>
