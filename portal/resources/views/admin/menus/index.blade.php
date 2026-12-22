@php($aud = \App\Models\MenuItem::AUDIENCES)
<x-layouts.admin title="Menus">
    <div class="mb-4 flex flex-wrap gap-2" role="tablist" aria-label="Menus">
        @foreach (\App\Models\MenuItem::MENUS as $key => $m)
            <a href="{{ route('admin.menus.index', ['menu' => $key]) }}" role="tab" aria-selected="{{ $menu === $key ? 'true' : 'false' }}" class="{{ $menu === $key ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $m['label'] }}</a>
        @endforeach
    </div>
    <p class="mb-6 max-w-3xl text-sm text-slate-600">Add, rename, reorder or hide links, and choose who sees each one: everyone, visitors who are not signed in, members, active members, staff, or only certain roles. Changes show on the site straight away.</p>

    @if (! $customised)
        <div class="card p-6">
            <h2 class="font-bold text-slate-900">This menu uses the built-in links</h2>
            <p class="mt-1 text-sm text-slate-600">Start editing to copy these links into the editor. You can go back to the built-in menu at any time.</p>
            <ul class="mt-4 space-y-1 text-sm">
                @foreach ($defaults as $d)
                    <li class="flex items-center gap-2"><x-icon :name="$d['icon']" class="h-4 w-4 text-brand-700" /><span class="font-semibold">{{ $d['label'] }}</span>@if($d['audience'] !== 'everyone')<span class="text-xs text-slate-500">({{ $aud[$d['audience']] }})</span>@endif</li>
                    @foreach ($d['children'] as $c)<li class="ml-6 flex items-center gap-2 text-slate-600"><x-icon :name="$c['icon']" class="h-4 w-4" />{{ $c['label'] }}</li>@endforeach
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.menus.customise') }}" class="mt-5">@csrf<input type="hidden" name="menu" value="{{ $menu }}"><button class="btn-primary"><x-icon name="square-pen" class="h-4 w-4" />Start editing this menu</button></form>
        </div>
    @else
        <div class="mb-3 flex flex-wrap justify-between gap-2">
            <a href="{{ route('admin.menus.create', ['menu' => $menu]) }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Add a link</a>
            <form method="POST" action="{{ route('admin.menus.reset') }}" data-confirm="Throw away your changes and go back to the built-in menu?">@csrf<input type="hidden" name="menu" value="{{ $menu }}"><button class="btn-ghost">Reset to built-in menu</button></form>
        </div>
        <ul class="card divide-y divide-slate-100">
            @forelse ($items as $item)
                @include('admin.menus.row', ['item' => $item, 'child' => false, 'first' => $loop->first, 'last' => $loop->last])
                @foreach ($item->children as $c)
                    @include('admin.menus.row', ['item' => $c, 'child' => true, 'first' => $loop->first, 'last' => $loop->last])
                @endforeach
            @empty
                <li class="p-6 text-sm text-slate-500">No links yet.</li>
            @endforelse
        </ul>
    @endif
</x-layouts.admin>
