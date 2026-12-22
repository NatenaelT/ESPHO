@if ($partners->isNotEmpty())
    <section class="py-14">
        <div class="container-page">
            <p class="text-center text-sm font-semibold tracking-wide text-leaf-600 uppercase">Working together</p>
            <h2 class="mt-1 text-center text-2xl font-bold tracking-tight text-slate-900">Our partners</h2>
        </div>
        @if ($v === 'grid')
            <ul class="container-page mt-8 grid grid-cols-3 items-center gap-6 sm:grid-cols-5 lg:grid-cols-8">
                @foreach ($partners as $p)
                    <li class="flex justify-center" title="{{ $p->name }}">@include('public.partials.partner-logo', ['p' => $p])</li>
                @endforeach
            </ul>
        @else
            @include('public.partials.partner-slider', ['partners' => $partners, 'full' => true])
        @endif
    </section>
@endif
