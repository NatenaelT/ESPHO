@php($focus = [
    ['Awareness & advocacy', 'megaphone', 'Promoting understanding of childhood cancer and shaping national health policies.'],
    ['Access to care', 'hospital', 'Expanding pediatric oncology services and removing barriers to treatment.'],
    ['Research & innovation', 'microscope', 'Strengthening evidence-based care through data collection, studies, and registries.'],
    ['Capacity building', 'graduation-cap', 'Training more pediatric hematology-oncology physicians and nurses, with national and international partners.'],
])
<section class="{{ $v === 'minimal' ? '' : 'bg-white' }} py-14">
    <div class="container-page">
        <div class="grid gap-6 lg:grid-cols-2">
            @foreach ([[$vision, 'Our vision', 'eye'], [$mission, 'Our mission', 'target']] as [$pg, $lbl, $ic])
                @if ($pg)
                    <div class="{{ $v === 'minimal' ? 'border-l-4 border-brand-600 pl-5' : 'rounded-3xl bg-gradient-to-br from-brand-50 to-white p-6 ring-1 ring-brand-100 sm:p-8' }}">
                        <p class="flex items-center gap-2 text-sm font-bold tracking-wide text-brand-700 uppercase"><x-icon :name="$ic" class="h-4 w-4" />{{ $lbl }}</p>
                        <p class="mt-3 text-xl font-semibold leading-snug text-slate-900">{{ plain_text($pg->body) }}</p>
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
        @if ($v === 'minimal')
            <ul class="mt-6 divide-y divide-slate-200 rounded-2xl bg-white ring-1 ring-slate-200">
                @foreach ($focus as [$t, $ic, $d])
                    <li class="flex gap-4 p-5"><x-icon :name="$ic" class="mt-0.5 h-6 w-6 flex-none text-brand-700" /><div><h3 class="font-bold text-slate-900">{{ $t }}</h3><p class="mt-1 text-sm text-slate-600">{{ $d }}</p></div></li>
                @endforeach
            </ul>
        @else
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($focus as [$t, $ic, $d])
                    <li class="rounded-2xl border border-slate-200 p-5">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-700 text-white"><x-icon :name="$ic" /></span>
                        <h3 class="mt-4 font-bold text-slate-900">{{ $t }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $d }}</p>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
