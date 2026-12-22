@php($actions = [
    ['Join ESPHO', 'user-plus', auth()->check() ? route('member.application.edit') : route('register'), 'bg-leaf-100 text-leaf-700'],
    ['Pay dues', 'credit-card', auth()->check() ? route('member.invoices.index') : route('login'), 'bg-amber-100 text-amber-700'],
    ['Share research', 'file-up', auth()->check() ? route('member.contributions.create') : route('login'), 'bg-violet-100 text-violet-700'],
    ['Guidelines', 'clipboard-check', route('resources.index'), 'bg-sky-100 text-sky-700'],
    ['Events', 'calendar-days', route('events.index'), 'bg-rose-100 text-rose-700'],
    ['Help & support', 'life-buoy', route('help.index'), 'bg-brand-100 text-brand-700'],
])
@if ($v === 'pills')
    <section class="border-b border-slate-200 bg-white">
        <ul class="container-page flex gap-2 overflow-x-auto py-3">
            @foreach ($actions as [$label, $ic, $url, $tone])
                <li class="flex-none"><a href="{{ $url }}" class="inline-flex min-h-11 items-center gap-2 rounded-full border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-800 hover:border-brand-300 hover:bg-brand-50"><span class="flex h-7 w-7 items-center justify-center rounded-full {{ $tone }}"><x-icon :name="$ic" class="h-4 w-4" /></span>{{ $label }}</a></li>
            @endforeach
        </ul>
    </section>
@else
    <section class="container-page relative z-10 mt-6 sm:-mt-6">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($actions as [$label, $ic, $url, $tone])
                <li><a href="{{ $url }}" class="card flex h-full items-center gap-3 p-3 transition hover:-translate-y-0.5 hover:shadow-md sm:p-4">
                    <span class="flex h-10 w-10 flex-none items-center justify-center rounded-xl {{ $tone }}"><x-icon :name="$ic" /></span>
                    <span class="text-sm font-bold text-slate-900">{{ $label }}</span>
                </a></li>
            @endforeach
        </ul>
    </section>
@endif
