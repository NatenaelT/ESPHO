<li class="flex flex-wrap items-center gap-3 p-3 sm:flex-nowrap {{ $child ? 'bg-slate-50/60 pl-8 sm:pl-12' : '' }} {{ $item->is_visible ? '' : 'opacity-60' }}">
    <span class="flex flex-none flex-col">
        <form method="POST" action="{{ route('admin.menus.move', $item) }}">@csrf<input type="hidden" name="dir" value="up"><button class="rounded p-0.5 text-slate-500 hover:bg-slate-200 disabled:opacity-30" @disabled($first) aria-label="Move {{ $item->label }} up" data-no-loading><x-icon name="chevron-up" class="h-4 w-4" /></button></form>
        <form method="POST" action="{{ route('admin.menus.move', $item) }}">@csrf<input type="hidden" name="dir" value="down"><button class="rounded p-0.5 text-slate-500 hover:bg-slate-200 disabled:opacity-30" @disabled($last) aria-label="Move {{ $item->label }} down" data-no-loading><x-icon name="chevron-down" class="h-4 w-4" /></button></form>
    </span>
    <span class="flex h-9 w-9 flex-none items-center justify-center rounded-lg bg-brand-50 text-brand-700"><x-icon :name="$item->icon ?: 'circle'" class="h-4 w-4" /></span>
    <span class="min-w-0 flex-1">
        <span class="block font-semibold text-slate-900">{{ $item->label }} @unless($item->is_visible)<span class="ml-1 rounded bg-slate-200 px-1.5 text-xs font-medium text-slate-600">Hidden</span>@endunless</span>
        <span class="block truncate text-xs text-slate-500">{{ $item->link ? (\App\Models\MenuItem::resolve($item->link) ?? $item->link) : 'Drop-down heading' }}</span>
    </span>
    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $item->audience === 'everyone' ? 'bg-slate-100 text-slate-600' : 'bg-amber-100 text-amber-800' }}">
        {{ $item->audience === 'roles' ? 'Roles: '.collect($item->roles)->map(fn ($r) => $roles[$r] ?? $r)->join(', ') : \App\Models\MenuItem::AUDIENCES[$item->audience] }}
    </span>
    <span class="flex flex-none gap-1">
        <form method="POST" action="{{ route('admin.menus.toggle', $item) }}">@csrf<button class="btn-ghost btn-sm" data-no-loading title="{{ $item->is_visible ? 'Hide this link' : 'Show this link' }}" aria-label="{{ $item->is_visible ? 'Hide' : 'Show' }} {{ $item->label }}"><x-icon :name="$item->is_visible ? 'eye' : 'eye-off'" class="h-4 w-4" /></button></form>
        @if (! $child && \App\Models\MenuItem::MENUS[$item->menu]['nested'])<a href="{{ route('admin.menus.create', ['menu' => $item->menu, 'parent' => $item->id]) }}" class="btn-ghost btn-sm" title="Add a sub-link"><x-icon name="plus" class="h-4 w-4" /><span class="sr-only">Add a sub-link under {{ $item->label }}</span></a>@endif
        <a href="{{ route('admin.menus.edit', $item) }}" class="btn-secondary btn-sm"><x-icon name="square-pen" class="h-4 w-4" />Edit</a>
        <form method="POST" action="{{ route('admin.menus.destroy', $item) }}" data-confirm="Remove “{{ $item->label }}”{{ $item->children->isNotEmpty() ? ' and its sub-links' : '' }}?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700" aria-label="Remove {{ $item->label }}"><x-icon name="trash-2" class="h-4 w-4" /></button></form>
    </span>
</li>
