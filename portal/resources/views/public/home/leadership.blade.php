@if ($leaders->isNotEmpty())
    <section class="container-page py-14">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="text-sm font-semibold tracking-wide text-leaf-600 uppercase">Leadership</p>
                <h2 class="mt-1 text-3xl font-bold tracking-tight text-slate-900">Executive committee</h2>
            </div>
            <a href="{{ route('leadership') }}" class="link inline-flex items-center gap-1 text-sm">Meet the team<x-icon name="arrow-right" class="h-4 w-4" /></a>
        </div>
        @if ($v === 'cards')
            <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($leaders as $p)
                    <li class="card flex flex-col items-center p-5 text-center">
                        @include('public.partials.avatar', ['person' => $p, 'size' => 'h-24 w-24'])
                        <p class="mt-3 font-bold leading-tight text-slate-900">{{ $p->name }}</p>
                        <p class="mt-1 text-sm text-brand-700">{{ $p->role_title }}</p>
                        @if ($p->affiliation ?? null)<p class="mt-1 text-xs text-slate-500">{{ $p->affiliation }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="-mx-4 mt-6 flex snap-x gap-4 overflow-x-auto px-4 pb-2 sm:mx-0 sm:grid sm:grid-cols-4 sm:overflow-visible sm:px-0 lg:grid-cols-8">
                @foreach ($leaders as $p)
                    <li class="w-32 flex-none snap-start text-center sm:w-auto">
                        @include('public.partials.avatar', ['person' => $p, 'size' => 'h-24 w-24'])
                        <p class="mt-3 text-sm font-bold leading-tight text-slate-900">{{ $p->name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $p->role_title }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
