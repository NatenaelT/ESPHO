<x-layouts.public :description="config('society.tagline')">
    <section class="relative overflow-hidden bg-gradient-to-br from-brand-950 via-brand-800 to-brand-700 text-white">
        <div class="absolute inset-0 opacity-20" aria-hidden="true" style="background-image: radial-gradient(circle at 20% 20%, #6cb33f 0, transparent 40%), radial-gradient(circle at 80% 60%, #608bfa 0, transparent 45%);"></div>
        <div class="container-page relative grid items-center gap-10 py-16 sm:py-20 lg:grid-cols-[1.3fr_1fr] lg:py-28">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-100 uppercase ring-1 ring-white/20">Professional society</p>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $hero['title'] }}</h1>
                <p class="mt-5 max-w-2xl text-lg text-brand-100 sm:text-xl">{{ $hero['text'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('register') }}" class="btn-accent px-6 text-base">Join the society</a>
                    <a href="{{ auth()->check() ? route('member.dashboard') : route('login') }}" class="btn border border-white/40 bg-white/10 px-6 text-base text-white hover:bg-white/20">Renew membership</a>
                    <a href="{{ route('resources.index') }}" class="btn px-6 text-base text-white underline-offset-4 hover:underline">Explore resources →</a>
                </div>
            </div>
            <div class="hidden justify-center lg:flex">
                <div class="rounded-[2rem] bg-white p-6 shadow-2xl shadow-brand-950/40">
                    <img src="{{ asset('images/logo.jpg') }}" alt="{{ config('society.short_name') }} logo" width="320" height="312" class="h-72 w-auto">
                </div>
            </div>
        </div>
    </section>

    <section class="container-page -mt-8 relative z-10">
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                ['Membership', 'Apply online, pay dues securely in birr and download your member card.', route('membership')],
                ['Knowledge hub', 'Guidelines, publications, presentations and training materials.', route('resources.index')],
                ['Events', 'Conferences, workshops and webinars for professionals.', route('events.index')],
            ] as [$t, $d, $u])
                <a href="{{ $u }}" class="card group p-6 transition hover:-translate-y-0.5 hover:shadow-md">
                    <h2 class="text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $t }}</h2>
                    <p class="mt-2 text-sm text-slate-600">{{ $d }}</p>
                </a>
            @endforeach
        </div>
    </section>

    @if ($mission)
        <section class="container-page py-16">
            <div class="grid gap-8 lg:grid-cols-[1fr_2fr]">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-leaf-600 uppercase">Our mission</p>
                    <h2 class="mt-2 text-3xl font-bold tracking-tight text-slate-900">{{ $mission->title }}</h2>
                </div>
                <div class="prose-content text-lg">{!! render_markdown($mission->body) !!}
                    <a href="{{ route('about') }}" class="link">More about the society →</a></div>
            </div>
        </section>
    @endif

    <section class="bg-white py-16">
        <div class="container-page">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-leaf-600 uppercase">Latest</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">News & announcements</h2>
                </div>
                <a href="{{ route('news.index') }}" class="link hidden sm:inline">All news →</a>
            </div>
            @if ($posts->isEmpty())
                <x-empty class="mt-8" title="No news yet">News and announcements will appear here.</x-empty>
            @else
                <div class="mt-8 grid gap-6 md:grid-cols-3">
                    @foreach ($posts as $post)@include('public.partials.post-card', ['post' => $post])@endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="container-page py-16">
        <div class="grid gap-12 lg:grid-cols-2">
            <div>
                <div class="flex items-end justify-between">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">Upcoming events</h2>
                    <a href="{{ route('events.index') }}" class="link text-sm">Calendar →</a>
                </div>
                <div class="mt-6 space-y-4">
                    @forelse ($events as $event)@include('public.partials.event-row', ['event' => $event])
                    @empty<x-empty title="No upcoming events">Check back soon.</x-empty>@endforelse
                </div>
            </div>
            <div>
                <div class="flex items-end justify-between">
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900">New resources</h2>
                    <a href="{{ route('resources.index') }}" class="link text-sm">Knowledge hub →</a>
                </div>
                <ul class="mt-6 space-y-3">
                    @forelse ($resources as $r)
                        <li><a href="{{ route('resources.show', $r->slug) }}" class="card flex items-start justify-between gap-4 p-4 hover:border-brand-300">
                            <span><span class="text-xs font-semibold tracking-wide text-leaf-700 uppercase">{{ \App\Models\Resource::TYPES[$r->type] ?? $r->type }}</span>
                                <span class="mt-0.5 block font-semibold text-slate-900">{{ $r->title }}</span></span>
                            @if ($r->visibility === 'members')<span class="flex-none rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Members</span>@endif
                        </a></li>
                    @empty<x-empty title="No resources yet" />@endforelse
                </ul>
            </div>
        </div>
    </section>

    <section class="container-page pb-4">
        <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-leaf-600 to-leaf-700 px-6 py-10 text-white sm:px-12 sm:py-14">
            <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-bold sm:text-3xl">Join a community of professionals</h2>
                    <p class="mt-2 max-w-xl text-leaf-50">Apply in minutes, track your application online and pay securely with telebirr, CBE Birr, cards and other methods enabled through Chapa.</p>
                </div>
                <a href="{{ route('register') }}" class="btn flex-none bg-white px-6 text-base text-leaf-700 hover:bg-leaf-50">Start your application</a>
            </div>
        </div>
    </section>

    @if ($partners->isNotEmpty())
        <section class="container-page py-16">
            <h2 class="text-center text-sm font-semibold tracking-wide text-slate-500 uppercase">Partners</h2>
            <ul class="mt-6 flex flex-wrap items-center justify-center gap-8">
                @foreach ($partners as $p)
                    <li>@if ($p->logo)<img src="{{ $p->logo->url() }}" alt="{{ $p->name }}" class="h-12 w-auto grayscale hover:grayscale-0" loading="lazy">@else<span class="font-semibold text-slate-600">{{ $p->name }}</span>@endif</li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="container-page py-12">
        <div class="card grid gap-6 p-6 sm:grid-cols-3 sm:p-8">
            <div><h2 class="font-bold text-slate-900">Contact the society</h2><p class="mt-1 text-sm text-slate-600">We usually respond within a few working days.</p></div>
            <div class="text-sm text-slate-700">
                @if (config('society.contact.email'))<p>{{ config('society.contact.email') }}</p>@endif
                @if (config('society.contact.phone'))<p>{{ config('society.contact.phone') }}</p>@endif
                @if (config('society.contact.address'))<p>{{ config('society.contact.address') }}</p>@endif
            </div>
            <div class="sm:text-right"><a href="{{ route('contact') }}" class="btn-primary">Send a message</a></div>
        </div>
    </section>
</x-layouts.public>
