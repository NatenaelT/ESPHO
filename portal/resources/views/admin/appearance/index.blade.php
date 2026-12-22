<x-layouts.admin title="Appearance">
    <p class="mb-6 max-w-3xl text-sm text-slate-600">Pick a theme for the whole site, then choose which homepage sections show, in what order and in which layout. Use <strong>Preview</strong> to see a theme on the live site before you switch; only you see the preview.</p>

    <section aria-labelledby="themes-h">
        <h2 id="themes-h" class="flex items-center gap-2 text-lg font-bold text-slate-900"><x-icon name="palette" class="h-5 w-5 text-brand-700" />Themes</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($themes as $key => $t)
                @php($isCurrent = $key === $current)
                <li class="card overflow-hidden {{ $isCurrent ? 'ring-2 ring-brand-600' : '' }}">
                    {{-- Miniature of the theme --}}
                    <div class="p-3" style="background: {{ $t['page_bg'] }}" aria-hidden="true">
                        <div class="overflow-hidden ring-1 ring-black/5" style="border-radius: {{ $t['radius'][2] }}">
                            <div class="flex items-center justify-between px-3 py-2" style="background: {{ $t['brand'][9] }}">
                                <span class="h-2 w-12 rounded-full bg-white/80"></span>
                                <span class="flex gap-1"><span class="h-2 w-6 rounded-full bg-white/40"></span><span class="h-2 w-6 rounded-full bg-white/40"></span></span>
                            </div>
                            <div class="space-y-2 px-3 py-4" style="background: linear-gradient(135deg, {{ $t['brand'][10] }}, {{ $t['brand'][7] }})">
                                <p class="text-base font-extrabold text-white" style="font-family: {{ $t['heading_font'] }}">Every child deserves a cure</p>
                                <span class="inline-block px-3 py-1 text-[11px] font-bold text-white" style="background: {{ $t['accent'][3] }}; border-radius: {{ $t['radius'][0] }}">Join</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2 bg-white p-3">
                                @foreach ([1, 2, 3] as $n)<span class="h-8 ring-1 ring-slate-200" style="border-radius: {{ $t['radius'][1] }}; background: {{ $n === 1 ? $t['brand'][1] : ($n === 2 ? $t['accent'][1] : '#fff') }}"></span>@endforeach
                            </div>
                        </div>
                    </div>
                    <div class="p-4">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-bold text-slate-900">{{ $t['name'] }}</h3>
                            @if (! empty($overrides[$key]))<span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Edited</span>@else<span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs text-slate-600">{{ $t['mood'] }}</span>@endif
                        </div>
                        <p class="mt-1 text-sm text-slate-600">{{ $t['description'] }}</p>
                        <div class="mt-2 flex gap-1" aria-hidden="true">@foreach ([3, 5, 7, 9] as $i)<span class="h-4 w-4 rounded-full" style="background: {{ $t['brand'][$i] }}"></span>@endforeach<span class="h-4 w-4 rounded-full" style="background: {{ $t['accent'][3] }}"></span></div>
                        <div class="mt-4 flex flex-wrap gap-2">
                            @if ($isCurrent)
                                <span class="btn-sm inline-flex items-center gap-1 rounded-lg bg-brand-50 font-semibold text-brand-800"><x-icon name="circle-check" class="h-4 w-4" />In use</span>
                            @else
                                <form method="POST" action="{{ route('admin.appearance.theme') }}">@csrf<input type="hidden" name="theme" value="{{ $key }}"><button class="btn-primary btn-sm">Use this theme</button></form>
                            @endif
                            <a href="{{ route('home', ['theme' => $key]) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm"><x-icon name="eye" class="h-4 w-4" />Preview</a>
                            <a href="{{ route('admin.appearance.theme.edit', $key) }}" class="btn-ghost btn-sm"><x-icon name="sliders-horizontal" class="h-4 w-4" />Customise</a>
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    <section aria-labelledby="sections-h" class="mt-10" x-data="{ rows: {{ Js::from(collect($sections)->map(fn ($s, $k) => ['key' => $k, 'label' => $s['label'], 'icon' => $s['icon'], 'visible' => $s['visible'], 'variant' => $s['variant'], 'variants' => $s['variants']])->values()) }},
        move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; const r = this.rows.splice(i, 1)[0]; this.rows.splice(j, 0, r); } }">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <h2 id="sections-h" class="flex items-center gap-2 text-lg font-bold text-slate-900"><x-icon name="layout-template" class="h-5 w-5 text-brand-700" />Homepage sections and layouts</h2>
            <form method="POST" action="{{ route('admin.appearance.reset') }}" data-confirm="Reset the homepage to the default order and layouts?">@csrf<button class="btn-ghost btn-sm">Reset to default</button></form>
        </div>
        <form method="POST" action="{{ route('admin.appearance.sections') }}" class="mt-4">
            @csrf
            <ol class="card divide-y divide-slate-100">
                <template x-for="(row, i) in rows" :key="row.key">
                    <li class="flex flex-wrap items-center gap-3 p-3 sm:flex-nowrap sm:p-4" :class="!row.visible && 'bg-slate-50 opacity-70'">
                        <input type="hidden" :name="`sections[${i}][key]`" :value="row.key">
                        <span class="flex flex-col">
                            <button type="button" data-no-loading class="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30" @click="move(i, -1)" :disabled="i === 0" :aria-label="`Move ${row.label} up`"><x-icon name="chevron-up" class="h-4 w-4" /></button>
                            <button type="button" data-no-loading class="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30" @click="move(i, 1)" :disabled="i === rows.length - 1" :aria-label="`Move ${row.label} down`"><x-icon name="chevron-down" class="h-4 w-4" /></button>
                        </span>
                        <span class="w-6 text-center text-sm font-semibold text-slate-400" x-text="i + 1"></span>
                        <span class="min-w-0 flex-1 font-semibold text-slate-900" x-text="row.label"></span>
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" class="h-5 w-5 rounded border-slate-300 text-brand-700" :name="`sections[${i}][visible]`" value="1" x-model="row.visible">Show</label>
                        <select class="input w-full sm:w-56" :name="`sections[${i}][variant]`" x-model="row.variant" :aria-label="`Layout for ${row.label}`">
                            <template x-for="(label, key) in row.variants" :key="key"><option :value="key" x-text="label" :selected="key === row.variant"></option></template>
                        </select>
                    </li>
                </template>
            </ol>
            <div class="mt-4 flex flex-wrap gap-3"><button class="btn-primary">Save homepage layout</button><a href="{{ route('home') }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="external-link" class="h-4 w-4" />Open homepage</a></div>
        </form>
    </section>
</x-layouts.admin>
