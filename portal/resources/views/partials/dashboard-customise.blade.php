{{-- "Customise" panel for a dashboard. Expects $layout from DashboardLayout::resolve(). --}}
<div x-show="editing" x-cloak class="card mb-6 border-brand-200 bg-brand-50/40 p-5"
    x-data="{ rows: {{ Js::from(collect($layout['order'])->map(fn ($k) => ['key' => $k, 'title' => $layout['titles'][$k], 'show' => ! in_array($k, $layout['hidden'], true)])->values()) }},
        move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; const r = this.rows.splice(i, 1)[0]; this.rows.splice(j, 0, r) } }">
    <h2 class="font-semibold text-slate-900">Customise your dashboard</h2>
    <p class="mt-1 text-sm text-slate-600">Untick what you don't need and move what you use most to the top. It is saved to your account, on every device.</p>
    <form method="POST" action="{{ route('member.dashboard.layout') }}" class="mt-4">
        @csrf @method('PUT')
        <input type="hidden" name="scope" value="{{ $layout['scope'] }}">
        <ol class="space-y-1.5">
            <template x-for="(row, i) in rows" :key="row.key">
                <li class="flex items-center gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">
                    <input type="hidden" name="order[]" :value="row.key">
                    <label class="flex flex-1 items-center gap-2 text-sm font-medium text-slate-800"><input type="checkbox" class="h-4 w-4 rounded text-brand-700" :checked="row.show" @change="row.show = $event.target.checked"><span x-text="row.title"></span></label>
                    <template x-if="!row.show"><input type="hidden" name="hidden[]" :value="row.key"></template>
                    <button type="button" data-no-loading class="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30" @click="move(i, -1)" :disabled="i === 0" :aria-label="`Move ${row.title} up`"><x-icon name="chevron-up" class="h-4 w-4" /></button>
                    <button type="button" data-no-loading class="rounded p-1 text-slate-500 hover:bg-slate-100 disabled:opacity-30" @click="move(i, 1)" :disabled="i === rows.length - 1" :aria-label="`Move ${row.title} down`"><x-icon name="chevron-down" class="h-4 w-4" /></button>
                </li>
            </template>
        </ol>
        <div class="mt-4 flex flex-wrap gap-2"><button class="btn-primary btn-sm">Save layout</button><button type="button" class="btn-ghost btn-sm" @click="editing = false" data-no-loading>Cancel</button><button name="reset" value="1" class="btn-ghost btn-sm">Back to default</button></div>
    </form>
</div>
