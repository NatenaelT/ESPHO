@php($join = auth()->check() ? [route('member.dashboard'), 'layout-dashboard', 'My account'] : [route('register'), 'user-plus', 'Join ESPHO'])
@if ($v === 'centered')
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="absolute inset-0 bg-gradient-to-b from-brand-900 to-brand-950" aria-hidden="true"></div>
        <div class="absolute left-1/2 top-0 h-80 w-[60rem] -translate-x-1/2 rounded-full bg-leaf-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="container-page relative py-16 text-center sm:py-24">
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-100 uppercase ring-1 ring-white/20"><x-icon name="ribbon" class="h-3.5 w-3.5" />Standing with every child against cancer</p>
            <h1 class="mx-auto mt-6 max-w-4xl text-4xl font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $hero['title'] }}</h1>
            <p class="mx-auto mt-5 max-w-2xl text-lg text-brand-100">{{ $hero['text'] }}</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ $join[0] }}" class="btn-accent px-6 text-base"><x-icon :name="$join[1]" />{{ $join[2] }}</a>
                <a href="{{ route('knowledge.index') }}" class="btn border border-white/40 bg-white/10 px-6 text-base text-white hover:bg-white/20"><x-icon name="book-open" />Knowledge hub</a>
            </div>
        </div>
    </section>
@elseif ($v === 'photo' && $hero['image'])
    <section class="relative isolate overflow-hidden bg-brand-950 text-white">
        <img src="{{ $hero['image']->url() }}" alt="" fetchpriority="high" decoding="async" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-40">
        <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand-950 via-brand-950/80 to-brand-900/30" aria-hidden="true"></div>
        <div class="container-page py-20 sm:py-28 lg:py-32">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-100 uppercase ring-1 ring-white/20"><x-icon name="ribbon" class="h-3.5 w-3.5" />Standing with every child against cancer</p>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $hero['title'] }}</h1>
                <p class="mt-5 text-lg text-brand-100">{{ $hero['text'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $join[0] }}" class="btn-accent px-6 text-base"><x-icon :name="$join[1]" />{{ $join[2] }}</a>
                    <a href="{{ route('knowledge.index') }}" class="btn border border-white/40 bg-white/10 px-6 text-base text-white hover:bg-white/20"><x-icon name="book-open" />Knowledge hub</a>
                </div>
            </div>
        </div>
    </section>
@else
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="absolute inset-0 bg-gradient-to-br from-brand-950 via-brand-900 to-brand-700" aria-hidden="true"></div>
        <div class="absolute -right-24 -top-24 h-96 w-96 rounded-full bg-leaf-500/20 blur-3xl" aria-hidden="true"></div>
        <div class="container-page relative grid items-center gap-10 py-12 sm:py-16 lg:grid-cols-[1.15fr_1fr] lg:py-20">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold tracking-wide text-leaf-100 uppercase ring-1 ring-white/20"><x-icon name="ribbon" class="h-3.5 w-3.5" />Standing with every child against cancer</p>
                <h1 class="mt-5 text-4xl font-extrabold tracking-tight text-balance sm:text-5xl lg:text-6xl">{{ $hero['title'] }}</h1>
                <p class="mt-5 max-w-2xl text-lg text-brand-100">{{ $hero['text'] }}</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ $join[0] }}" class="btn-accent px-6 text-base"><x-icon :name="$join[1]" />{{ $join[2] }}</a>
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
@endif
