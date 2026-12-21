<x-auth-card title="Save your recovery codes" subtitle="Two-factor authentication is now on.">
    <p class="text-sm text-slate-700">Store these one-time recovery codes somewhere safe. Each can be used once if you lose access to your authenticator app. They will not be shown again.</p>
    <ul class="mt-4 grid grid-cols-2 gap-2 rounded-lg bg-slate-100 p-4 font-mono text-sm">@foreach ($codes as $c)<li>{{ $c }}</li>@endforeach</ul>
    <a href="{{ auth()->user()->isStaff() ? route('admin.dashboard') : route('member.dashboard') }}" class="btn-primary mt-6 w-full">I have saved my codes</a>
</x-auth-card>
