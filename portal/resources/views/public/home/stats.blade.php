@if ($stats)
    @if ($v === 'band')
        <section class="mt-10 bg-brand-800 py-10 text-white">
            <dl class="container-page grid grid-cols-2 gap-6 text-center lg:grid-cols-4">
                @foreach ($stats as [$value, $label])
                    <div class="flex flex-col-reverse"><dt class="mt-1 text-sm text-brand-100">{{ $label }}</dt><dd class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
    @else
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
@endif
