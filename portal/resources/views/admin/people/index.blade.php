<x-layouts.admin title="Leadership & speakers">
    <nav class="flex flex-wrap gap-2">
        @foreach (\App\Models\Person::GROUPS as $k => $l)
            <a href="{{ route('admin.people.index', ['group' => $k]) }}" class="btn-sm {{ $group === $k ? 'btn-primary' : 'btn-secondary' }}">{{ $l }}</a>
        @endforeach
    </nav>
    <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_360px]">
        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($people as $p)
                <li class="card flex items-center gap-3 p-3 {{ $p->is_visible ? '' : 'opacity-60' }}">
                    @include('public.partials.avatar', ['person' => $p, 'size' => 'h-14 w-14'])
                    <div class="min-w-0 flex-1"><p class="truncate font-semibold">{{ $p->name }}</p><p class="truncate text-xs text-slate-500">{{ $p->role_title }}</p></div>
                    <a href="{{ route('admin.people.edit', $p) }}" class="btn-secondary btn-sm px-2"><span class="sr-only">Edit</span><x-icon name="pencil" class="h-4 w-4" /></a>
                </li>
            @empty
                <li class="sm:col-span-2 xl:col-span-3"><x-empty title="No one listed yet" /></li>
            @endforelse
        </ul>
        <form method="POST" action="{{ route('admin.people.store') }}" enctype="multipart/form-data" class="card h-fit space-y-4 p-5">
            @csrf
            <h2 class="font-bold">Add a person</h2>
            <input type="hidden" name="group" value="{{ $group }}">
            <x-field name="name" label="Name" required />
            <x-field name="role_title" label="Role or title" />
            <x-field name="organization" label="Organization" />
            <x-field name="bio" type="textarea" rows="4" label="Short biography" />
            <x-field name="sort_order" type="number" label="Order" value="{{ $people->count() }}" />
            <x-dropzone name="photo" label="Photo" accept="image/*" :max-mb="15" />
            <button class="btn-primary w-full"><x-icon name="plus" class="h-4 w-4" />Add</button>
        </form>
    </div>
</x-layouts.admin>
