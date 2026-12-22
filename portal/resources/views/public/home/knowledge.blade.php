@php($dark = $v !== 'light')
<section class="{{ $dark ? 'bg-gradient-to-br from-brand-950 to-brand-800 text-white' : 'bg-white' }} py-14">
    <div class="container-page">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold tracking-wide uppercase {{ $dark ? 'text-leaf-100' : 'text-leaf-600' }}">Knowledge hub</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight {{ $dark ? '' : 'text-slate-900' }}">Evidence from Ethiopian clinicians</h2>
                <p class="mt-2 max-w-2xl {{ $dark ? 'text-brand-100' : 'text-slate-600' }}">Guidelines, publications, research and grants from ESPHO and its members, in one place.</p>
            </div>
            <a href="{{ auth()->check() ? route('member.contributions.create') : route('login') }}" class="{{ $dark ? 'btn flex-none bg-white text-brand-800 hover:bg-brand-50' : 'btn-primary flex-none' }}"><x-icon name="file-up" />Share your work</a>
        </div>
        <ul class="mt-8 grid gap-4 md:grid-cols-3">
            @forelse ($contributions->concat($resources)->take(6) as $k)
                @php($isC = $k instanceof \App\Models\Contribution)
                <li><a href="{{ $isC ? route('knowledge.show', $k->slug) : route('resources.show', $k->slug) }}" class="flex h-full gap-3 rounded-2xl p-4 {{ $dark ? 'bg-white/5 ring-1 ring-white/10 hover:bg-white/10' : 'bg-slate-50 ring-1 ring-slate-200 hover:bg-brand-50 hover:ring-brand-200' }}">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $dark ? 'bg-white/10' : 'bg-brand-100 text-brand-700' }}"><x-icon :name="$isC ? $k->typeIcon() : 'library'" /></span>
                    <span class="min-w-0"><span class="block text-xs font-semibold tracking-wide uppercase {{ $dark ? 'text-leaf-100' : 'text-leaf-700' }}">{{ $isC ? $k->typeLabel() : (\App\Models\Resource::TYPES[$k->type] ?? 'Resource') }}</span>
                        <span class="mt-0.5 line-clamp-2 block font-semibold {{ $dark ? '' : 'text-slate-900' }}">{{ $k->title }}</span>
                        <span class="mt-1 block truncate text-xs {{ $dark ? 'text-brand-200' : 'text-slate-500' }}">{{ $isC ? ($k->authors ?: $k->user?->name) : $k->authors }}@if($k->year) · {{ $k->year }}@endif</span></span>
                </a></li>
            @empty
                <li class="md:col-span-3 rounded-2xl p-6 {{ $dark ? 'bg-white/5 text-brand-100 ring-1 ring-white/10' : 'bg-slate-50 text-slate-600 ring-1 ring-slate-200' }}">Be the first to share a publication, study or grant with fellow members.</li>
            @endforelse
        </ul>
    </div>
</section>
