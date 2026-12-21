<x-auth-card title="Create your account" subtitle="Step 1 of your membership application.">
    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="first_name" label="First name" required autocomplete="given-name" />
            <x-field name="last_name" label="Last name" required autocomplete="family-name" />
        </div>
        <x-field name="email" type="email" label="Email address" required autocomplete="email" help="We will send a link to verify this address." />
        <x-field name="password" type="password" label="Password" required autocomplete="new-password" help="At least 10 characters with letters and numbers." />
        <x-field name="password_confirmation" type="password" label="Confirm password" required autocomplete="new-password" />
        <div class="space-y-3 rounded-lg bg-slate-50 p-4">
            @php($termsLink = '<a class="link" target="_blank" href="'.route('page', 'terms').'">terms of use</a>')
            @php($privacyLink = '<a class="link" target="_blank" href="'.route('page', 'privacy').'">privacy notice</a>')
            <x-checkbox name="accept_terms" :label="'I accept the '.$termsLink" />
            <x-checkbox name="accept_privacy" :label="'I have read the '.$privacyLink.' and consent to my information being processed for membership'" />
        </div>
        <button class="btn-primary w-full">Create account</button>
    </form>
    <x-slot:footer>Already have an account? <a href="{{ route('login') }}" class="link">Sign in</a></x-slot:footer>
</x-auth-card>
