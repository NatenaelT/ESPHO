<x-layouts.public :description="config('society.tagline')">
    {{-- Hero --}}
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="absolute inset-0 bg-gradient-to-br from-brand-950 via-brand-900 to-brand-700" aria-hidden="true"></div>
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-leaf-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="container-page relative grid items-center gap-10 py-12 sm:py-16 lg:grid-cols-[1.15fr_1fr] lg:py-20">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-100 uppercase ring-1 ring-white/20"><x-icon name="ribbon" class="h-3.5 w-3.5" />Standing with every child against cancer</p>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $hero['title'] }}</h1>
                <p class="mt-5 max-w-2xl text-lg text-brand-100">{{ $hero['text'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    @auth
                        <a href="{{ route('member.dashboard') }}" class="btn-accent px-6 text-base"><x-icon name="layout-dashboard" />My account</a>
                    @else
                        <a href="{{ route('register') }}" class="btn-accent px-6 text-base"><x-icon name="user-plus" />Join ESPHO</a>
                    @endauth
                    <a href="{{ route('knowledge.index') }}" class="btn border border-white/40 bg-white/10 px-6 text-base text-white hover:bg-white/20"><x-icon name="book-open" />Knowledge hub</a>
                </div>
            </div>
            @if ($hero['image'])
                <div class="relative hidden sm:block">
                    <img src="{{ $hero['image']->url() }}" alt="{{ $hero['image']->alt_text }}" width="1400" height="933" fetchpriority="high" decoding="async"
                        class="aspect-[4/3] w-full rounded-[2rem] object-cover shadow-2xl shadow-black/40 ring-1 ring-white/10">
                    <div class="absolute -bottom-5 left-5 flex items-center gap-3 rounded-2xl bg-white px-4 py-3 text-slate-900 shadow-xl">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-leaf-100 text-leaf-700"><x-icon name="heart-handshake" /></span>
                        <span class="text-sm"><span class="block font-bold">Compassionate care</span><span class="text-slate-500">Working together for a healthy tomorrow</span></span>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- One-tap actions --}}
    <section class="container-page relative z-10 mt-6 sm:-mt-6">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ([
                ['Join ESPHO', 'user-plus', auth()->check() ? route('member.application.edit') : route('register'), 'bg-leaf-100 text-leaf-700'],
                ['Pay dues', 'credit-card', auth()->check() ? route('member.invoices.index') : route('login'), 'bg-amber-100 text-amber-700'],
                ['Share research', 'file-up', auth()->check() ? route('member.contributions.create') : route('login'), 'bg-violet-100 text-violet-700'],
                ['Guidelines', 'clipboard-check', route('resources.index'), 'bg-sky-100 text-sky-700'],
                ['Events', 'calendar-days', route('events.index'), 'bg-rose-100 text-rose-700'],
                ['Find a colleague', 'users', auth()->check() ? route('member.directory') : route('login'), 'bg-brand-100 text-brand-700'],
            ] as [$label, $ic, $url, $tone])
                <li><a href="{{ $url }}" class="card flex h-full items-center gap-3 p-3 transition hover:-translate-y-0.5 hover:shadow-md sm:p-4">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$ic" /></span>
                    <span class="text-sm font-bold text-slate-900">{{ $label }}</span>
                </a></li>
            @endforeach
        </ul>
    </section>

    {{-- Key figures --}}
    @if ($stats)
        <section class="container-page py-12">
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($stats as [$value, $label])
                    <div class="flex flex-col-reverse rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                        <dt class="mt-1 text-sm text-slate-600">{{ $label }}</dt>
                        <dd class="text-3xl font-extrabold tracking-tight text-brand-800 sm:text-4xl">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    {{-- Vision, mission, focus areas --}}
    <section class="bg-white py-14">
        <div class="container-page">
            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ([[$vision, 'Our vision', 'eye'], [$mission, 'Our mission', 'target']] as [$pg, $lbl, $ic])
                    @if ($pg)
                        <div class="rounded-3xl bg-gradient-to-br from-brand-50 to-white p-6 ring-1 ring-brand-100 sm:p-8">
                            <p class="flex items-center gap-2 text-sm font-bold tracking-wide text-brand-700 uppercase"><x-icon :name="$ic" class="h-4 w-4" />{{ $lbl }}</p>
                            <p class="mt-3 text-xl font-semibold leading-snug text-slate-900">{{ strip_tags($pg->body) }}</p>
                        </div>
                    @endif
                @endforeach
            </div>
            <div class="mt-12 flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-leaf-600 uppercase">How we help</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Four strategic focus areas</h2>
                </div>
                <a href="{{ route('page', 'objectives') }}" class="link hidden items-center gap-1 sm:inline-flex">Learn more<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Awareness & advocacy', 'megaphone', 'Promoting understanding of childhood cancer and shaping national health policies.'],
                    ['Access to care', 'hospital', 'Expanding pediatric oncology services and removing barriers to treatment.'],
                    ['Research & innovation', 'microscope', 'Strengthening evidence-based care through data collection, studies, and registries.'],
                    ['Capacity building', 'graduation-cap', 'Training more pediatric hematology-oncology physicians and nurses, with national and international partners.'],
                ] as [$t, $ic, $d])
                    <li class="rounded-2xl border border-slate-200 p-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-700 text-white"><x-icon :name="$ic" /></span>
                        <h3 class="mt-4 font-bold text-slate-900">{{ $t }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- News + featured event --}}
    <section class="container-page py-14">
        <div class="grid gap-10 lg:grid-cols-[2fr_1fr]">
            <div>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="newspaper" class="h-6 w-6 text-brand-700" />Latest news</h2>
                    <a href="{{ route('news.index') }}" class="link inline-flex items-center gap-1 text-sm">All news<x-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
                @if ($posts->isEmpty())
                    <x-empty class="mt-6" title="News is on its way">Follow us on social media for the latest updates.</x-empty>
                @else
                    <div class="mt-6 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($posts as $post)@include('public.partials.post-card', ['post' => $post])@endforeach
                    </div>
                @endif
            </div>
            <div>
                <div class="flex items-end justify-between gap-4">
                    <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="calendar-days" class="h-6 w-6 text-brand-700" />Events</h2>
                    <a href="{{ route('events.index') }}" class="link inline-flex items-center gap-1 text-sm">Calendar<x-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
                @if ($featured)
                    <a href="{{ route('events.show', $featured->slug) }}" class="card group mt-6 block overflow-hidden">
                        @if ($featured->cover)<img src="{{ $featured->cover->url() }}" alt="" loading="lazy" decoding="async" class="aspect-[16/9] w-full object-cover">@endif
                        <div class="p-5">
                            <p class="text-xs font-bold tracking-wide uppercase {{ $featured->isPast() ? 'text-slate-500' : 'text-leaf-700' }}">{{ $featured->isPast() ? 'Recent event' : 'Coming up' }}</p>
                            <h3 class="mt-1 text-lg font-bold text-slate-900 group-hover:text-brand-700">{{ $featured->title }}</h3>
                            <p class="mt-2 flex items-center gap-2 text-sm text-slate-600"><x-icon name="calendar" class="h-4 w-4" />{{ local_date($featured->starts_at, 'j M Y') }}@if($featured->ends_at && ! $featured->ends_at->isSameDay($featured->starts_at)) – {{ local_date($featured->ends_at, 'j M Y') }}@endif</p>
                            @if ($featured->location)<p class="mt-1 flex items-center gap-2 text-sm text-slate-600"><x-icon name="map-pin" class="h-4 w-4" />{{ $featured->location }}</p>@endif
                        </div>
                    </a>
                    <div class="mt-4 space-y-3">
                        @foreach ($events->where('id', '!=', $featured->id) as $event)@include('public.partials.event-row', ['event' => $event])@endforeach
                    </div>
                @else
                    <x-empty class="mt-6" title="No events scheduled">New events will appear here.</x-empty>
                @endif
            </div>
        </div>
    </section>

    {{-- Knowledge hub --}}
    <section class="bg-gradient-to-br from-brand-950 to-brand-800 py-14 text-white">
        <div class="container-page">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-leaf-100 uppercase">Knowledge hub</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight">Evidence from Ethiopian clinicians</h2>
                    <p class="mt-2 max-w-2xl text-brand-100">Guidelines, publications, research and grants from ESPHO and its members, in one place.</p>
                </div>
                <a href="{{ auth()->check() ? route('member.contributions.create') : route('login') }}" class="btn flex-none bg-white text-brand-800 hover:bg-brand-50"><x-icon name="file-up" />Share your work</a>
            </div>
            <ul class="mt-8 grid gap-4 md:grid-cols-3">
                @forelse ($contributions->concat($resources)->take(6) as $k)
                    @php($isC = $k instanceof \App\Models\Contribution)
                    <li><a href="{{ $isC ? route('knowledge.show', $k->slug) : route('resources.show', $k->slug) }}" class="flex h-full gap-3 rounded-2xl bg-white/5 p-4 ring-1 ring-white/10 hover:bg-white/10">
                        <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl bg-white/10"><x-icon :name="$isC ? $k->typeIcon() : 'library'" /></span>
                        <span class="min-w-0"><span class="block text-xs font-semibold tracking-wide text-leaf-100 uppercase">{{ $isC ? $k->typeLabel() : (\App\Models\Resource::TYPES[$k->type] ?? 'Resource') }}</span>
                            <span class="mt-0.5 line-clamp-2 block font-semibold">{{ $k->title }}</span>
                            <span class="mt-1 block truncate text-xs text-brand-200">{{ $isC ? ($k->authors ?: $k->user?->name) : $k->authors }}@if($k->year) · {{ $k->year }}@endif</span></span>
                    </a></li>
                @empty
                    <li class="md:col-span-3 rounded-2xl bg-white/5 p-6 text-brand-100 ring-1 ring-white/10">Be the first to share a publication, study or grant with fellow members.</li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- Leadership --}}
    @if ($leaders->isNotEmpty())
        <section class="container-page py-14">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="text-sm font-semibold tracking-wide text-leaf-600 uppercase">Leadership</p>
                    <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Executive committee</h2>
                </div>
                <a href="{{ route('leadership') }}" class="link inline-flex items-center gap-1 text-sm">Meet the team<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
            <ul class="-mx-4 mt-6 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-4 sm:overflow-visible sm:px-0 lg:grid-cols-8">
                @foreach ($leaders as $p)
                    <li class="w-32 flex-none snap-start text-center sm:w-auto">
                        @include('public.partials.avatar', ['person' => $p, 'size' => 'h-24 w-24'])
                        <p class="mt-3 text-sm font-bold leading-tight text-slate-900">{{ $p->name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $p->role_title }}</p>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Gallery --}}
    @if ($gallery->isNotEmpty())
        <section class="bg-white py-14">
            <div class="container-page">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="flex items-center gap-2 text-2xl font-bold tracking-tight text-slate-900"><x-icon name="images" class="h-6 w-6 text-brand-700" />Moments of hope & progress</h2>
                    <a href="{{ route('gallery') }}" class="link inline-flex items-center gap-1 text-sm">Full gallery<x-icon name="arrow-right" class="h-4 w-4" /></a>
                </div>
                <ul class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                    @foreach ($gallery as $g)
                        <li><a href="{{ route('gallery') }}" class="group block overflow-hidden rounded-2xl"><img src="{{ $g->media->url() }}" alt="{{ $g->caption ?: $g->title }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover transition group-hover:scale-105"></a></li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- Partners --}}
    @if ($partners->isNotEmpty())
        <section class="container-page py-14">
            <h2 class="text-center text-sm font-semibold tracking-wide text-slate-500 uppercase">Our partners</h2>
            <ul class="mt-6 grid grid-cols-3 items-center gap-6 sm:grid-cols-5 lg:grid-cols-8">
                @foreach ($partners as $p)
                    <li class="flex justify-center" title="{{ $p->name }}">@if ($p->logo)<img src="{{ $p->logo->url() }}" alt="{{ $p->name }}" class="h-12 w-auto max-w-[120px] object-contain" loading="lazy" decoding="async">@else<span class="text-sm font-semibold text-slate-600">{{ $p->name }}</span>@endif</li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Join --}}
    <section class="container-page pb-4">
        <div class="overflow-hidden rounded-3xl bg-gradient-to-r from-leaf-600 to-leaf-700 px-6 py-10 text-white sm:px-12 sm:py-12">
            <div class="flex flex-col gap-6 md:flex-row md:items-center md:justify-between">
                <div>
                    <h2 class="text-2xl font-bold sm:text-3xl">Join the movement</h2>
                    <p class="mt-2 max-w-xl text-leaf-50">Become part of a national effort to transform childhood cancer care. Apply in minutes and pay with telebirr, CBE Birr or card.</p>
                </div>
                <a href="{{ route('membership') }}" class="btn flex-none bg-white px-6 text-base text-leaf-700 hover:bg-leaf-50"><x-icon name="badge-check" />See membership options</a>
            </div>
        </div>
    </section>
</x-layouts.public>
