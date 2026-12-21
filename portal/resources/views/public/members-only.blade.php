<x-layouts.public title="Members only" :noindex="true">
    <div class="container-page max-w-2xl py-20 text-center">
        <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-brand-100 text-brand-700">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/></svg>
        </span>
        <h1 class="mt-5 text-3xl font-bold text-slate-900">This is for members</h1>
        <p class="mt-3 text-slate-600">
            @if ($signedIn)
                Your account doesn't have an active membership yet. Apply or renew to read member content.
            @else
                Sign in with an active membership to read this, or join the society.
            @endif
        </p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            @if ($signedIn)
                <a href="{{ route('member.dashboard') }}" class="btn-primary">Go to my account</a>
            @else
                <a href="{{ route('login') }}" class="btn-primary">Sign in</a>
            @endif
            <a href="{{ route('membership') }}" class="btn-secondary">Ways to join</a>
        </div>
    </div>
</x-layouts.public>
