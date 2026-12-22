@php($flat = collect($destinations)->flatMap(fn ($g) => $g)->all())
@php($choice = old('link_choice', $item->link === null ? '' : (isset($flat[$item->link]) ? $item->link : 'custom')))
<x-layouts.admin :title="$item->exists ? 'Edit link' : 'Add a link'">
    <form method="POST" action="{{ $item->exists ? route('admin.menus.update', $item) : route('admin.menus.store') }}" class="grid gap-6 lg:grid-cols-3"
        x-data="{ choice: {{ Js::from($choice) }}, audience: {{ Js::from(old('audience', $item->audience)) }}, icon: {{ Js::from(old('icon', $item->icon)) }}, q: '', open: false, icons: {{ Js::from($icons) }},
            get list() { const q = this.q.toLowerCase(); return Object.keys(this.icons).filter((k) => !q || k.includes(q)).slice(0, 120) } }">
        @csrf @if ($item->exists) @method('PUT') @endif
        <input type="hidden" name="menu" value="{{ $item->menu }}">
        <section class="card space-y-4 p-6 lg:col-span-2">
            <p class="text-sm text-slate-500">Menu: <strong>{{ \App\Models\MenuItem::MENUS[$item->menu]['label'] }}</strong></p>
            <x-field name="label" label="Text shown" :value="$item->label" required />
            @if ($parents)
                <x-select name="parent_id" label="Place it" :options="$parents" :value="$item->parent_id" placeholder="At the top level" help="Choose a top-level link to show this inside its drop-down." />
            @endif
            <div>
                <label for="f_link_choice" class="label">Goes to</label>
                <select id="f_link_choice" name="link_choice" class="input" x-model="choice">
                    <option value="">Nothing (drop-down heading only)</option>
                    @foreach ($destinations as $group => $opts)
                        <optgroup label="{{ $group }}">@foreach ($opts as $k => $v)<option value="{{ $k }}" @selected($choice === $k)>{{ $v }}</option>@endforeach</optgroup>
                    @endforeach
                    <option value="custom" @selected($choice === 'custom')>Another address…</option>
                </select>
                @error('link_choice')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
            <div x-show="choice === 'custom'" x-cloak><x-field name="custom_link" label="Address" :value="$choice === 'custom' ? $item->link : ''" help="https://… for another site, or a path on this site such as /p/annual-report" /></div>
            <x-field name="hint" label="Short description (shown in drop-downs)" :value="$item->hint" />
            <div>
                <span class="label">Icon</span>
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-700"><svg x-show="icon && icons[icon]" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" x-html="icons[icon] || ''" aria-hidden="true"></svg></span>
                    <input type="hidden" name="icon" :value="icon">
                    <button type="button" class="btn-secondary btn-sm" @click="open = !open" data-no-loading><span x-text="icon || 'Choose an icon'"></span></button>
                    <button type="button" class="btn-ghost btn-sm" x-show="icon" @click="icon = ''" data-no-loading>No icon</button>
                </div>
                <div x-show="open" x-cloak class="mt-3 rounded-xl border border-slate-200 p-3">
                    <input type="search" x-model="q" class="input" placeholder="Search icons, e.g. calendar, book, heart" aria-label="Search icons">
                    <ul class="mt-3 grid max-h-64 grid-cols-6 gap-1 overflow-y-auto sm:grid-cols-10">
                        <template x-for="k in list" :key="k"><li><button type="button" data-no-loading class="flex h-10 w-full items-center justify-center rounded-lg hover:bg-brand-50" :class="icon === k && 'bg-brand-100 text-brand-800'" @click="icon = k; open = false" :title="k" :aria-label="k">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" x-html="icons[k]" aria-hidden="true"></svg></button></li></template>
                    </ul>
                </div>
                @error('icon')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
            </div>
        </section>
        <aside class="space-y-6">
            <section class="card space-y-4 p-6">
                <h2 class="font-semibold text-slate-900">Who sees this link</h2>
                <div class="space-y-2">
                    @foreach (\App\Models\MenuItem::AUDIENCES as $k => $v)
                        <label class="flex items-center gap-2 text-sm"><input type="radio" name="audience" value="{{ $k }}" x-model="audience" class="h-4 w-4 text-brand-700" @checked(old('audience', $item->audience) === $k)>{{ $v }}</label>
                    @endforeach
                </div>
                <div x-show="audience === 'roles'" x-cloak class="space-y-1.5 rounded-lg bg-slate-50 p-3">
                    @foreach ($roles as $slug => $name)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="roles[]" value="{{ $slug }}" class="h-4 w-4 rounded text-brand-700" @checked(in_array($slug, old('roles', $item->roles ?? []), true))>{{ $name }}</label>
                    @endforeach
                    <p class="text-xs text-slate-500">Super administrators always see every link.</p>
                </div>
                <x-checkbox name="is_visible" label="Show this link" :checked="$item->is_visible ?? true" />
                <x-checkbox name="new_tab" label="Open in a new tab" :checked="$item->new_tab" />
            </section>
            <div class="flex gap-2"><button class="btn-primary flex-1">Save link</button><a href="{{ route('admin.menus.index', ['menu' => $item->menu]) }}" class="btn-secondary">Cancel</a></div>
        </aside>
    </form>
</x-layouts.admin>
