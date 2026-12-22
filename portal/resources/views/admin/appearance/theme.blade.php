@php($fonts = config('themes.font_labels'))
@php($radii = config('themes.radius_labels'))
@php($brandBase = old('brand_hex', $override['brand_hex'] ?? $base['brand'][6]))
@php($accentBase = old('accent_hex', $override['accent_hex'] ?? $base['accent'][2]))
@php($pageBg = old('page_bg', $override['page_bg'] ?? $base['page_bg']))
<x-layouts.admin :title="'Customise '.$base['name']">
    <a href="{{ route('admin.appearance') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-800"><x-icon name="chevron-left" class="h-4 w-4" />Back to appearance</a>

    <div x-data="{ brand: '{{ $brandBase }}', accent: '{{ $accentBase }}', page: '{{ $pageBg }}' }" class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <form method="POST" action="{{ route('admin.appearance.theme.save', $key) }}" class="card space-y-6 p-6">
            @csrf @method('PUT')
            <p class="text-sm text-slate-600">Change the colours, fonts and corners for <strong>{{ $base['name'] }}</strong>. Leave a colour as it is to keep the original. The lighter and darker shades are worked out automatically from the main colour.</p>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="brand_hex" class="block text-sm font-medium text-slate-700">Main colour</label>
                    <p class="text-xs text-slate-500">Buttons, links and headers.</p>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="color" id="brand_hex" name="brand_hex" value="{{ $brandBase }}" x-model="brand" class="h-10 w-14 flex-none cursor-pointer rounded border border-slate-300 bg-white p-0.5">
                        <input type="text" aria-label="Main colour hex" x-model="brand" class="input font-mono" pattern="#[0-9a-fA-F]{6}">
                    </div>
                </div>
                <div>
                    <label for="accent_hex" class="block text-sm font-medium text-slate-700">Highlight colour</label>
                    <p class="text-xs text-slate-500">“Join”, success and call-to-action.</p>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="color" id="accent_hex" name="accent_hex" value="{{ $accentBase }}" x-model="accent" class="h-10 w-14 flex-none cursor-pointer rounded border border-slate-300 bg-white p-0.5">
                        <input type="text" aria-label="Highlight colour hex" x-model="accent" class="input font-mono" pattern="#[0-9a-fA-F]{6}">
                    </div>
                </div>
                <x-select name="font" label="Body font" :options="['' => 'Original (theme default)'] + $fonts" :value="old('font', $override['font'] ?? '')" />
                <x-select name="heading_font" label="Heading font" :options="['' => 'Original (theme default)'] + $fonts" :value="old('heading_font', $override['heading_font'] ?? '')" />
                <x-select name="radius" label="Corner style" :options="['' => 'Original (theme default)'] + $radii" :value="old('radius', $override['radius'] ?? '')" />
                <div>
                    <label for="page_bg" class="block text-sm font-medium text-slate-700">Page background</label>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="color" id="page_bg" name="page_bg" value="{{ $pageBg }}" x-model="page" class="h-10 w-14 flex-none cursor-pointer rounded border border-slate-300 bg-white p-0.5">
                        <input type="text" aria-label="Page background hex" x-model="page" class="input font-mono" pattern="#[0-9a-fA-F]{6}">
                    </div>
                </div>
            </div>

            @if ($errors->any())<ul class="rounded-lg bg-rose-50 p-3 text-sm text-rose-700">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>@endif

            <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-4">
                <button class="btn-primary"><x-icon name="check" class="h-4 w-4" />Save theme</button>
                <a href="{{ route('home', ['theme' => $key]) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="h-4 w-4" />Preview on site</a>
                @if (! empty($override))
                    <form method="POST" action="{{ route('admin.appearance.theme.reset', $key) }}" class="ml-auto" data-confirm="Undo your changes and return “{{ $base['name'] }}” to its original design?">@csrf @method('DELETE')<button class="btn-ghost text-rose-700"><x-icon name="rotate-ccw" class="h-4 w-4" />Reset to original</button></form>
                @endif
            </div>
        </form>

        <div class="lg:sticky lg:top-20 lg:self-start">
            <p class="mb-2 text-sm font-semibold text-slate-700">Live preview</p>
            <div class="card overflow-hidden p-3" :style="`background:${page}`">
                <div class="overflow-hidden rounded-xl ring-1 ring-black/5">
                    <div class="flex items-center justify-between px-3 py-2" :style="`background:${brand}`">
                        <span class="h-2 w-12 rounded-full bg-white/80"></span>
                        <span class="flex gap-1"><span class="h-2 w-6 rounded-full bg-white/40"></span><span class="h-2 w-6 rounded-full bg-white/40"></span></span>
                    </div>
                    <div class="space-y-2 px-3 py-5" :style="`background:${brand}`">
                        <p class="text-lg font-extrabold text-white">Every child deserves a cure</p>
                        <span class="inline-block rounded-md px-3 py-1 text-xs font-bold text-white" :style="`background:${accent}`">Join</span>
                    </div>
                    <div class="grid grid-cols-3 gap-2 bg-white p-3">
                        <span class="h-8 rounded-lg ring-1 ring-slate-200" :style="`background:${brand}22`"></span>
                        <span class="h-8 rounded-lg ring-1 ring-slate-200" :style="`background:${accent}22`"></span>
                        <span class="h-8 rounded-lg bg-white ring-1 ring-slate-200"></span>
                    </div>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-500">The shades, buttons and the rest of the site update when you save. Use <strong>Preview on site</strong> to see the full result.</p>
        </div>
    </div>
</x-layouts.admin>
