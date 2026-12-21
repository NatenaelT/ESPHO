<x-layouts.admin :title="'Edit '.$person->name">
    <form method="POST" action="{{ route('admin.people.update', $person) }}" enctype="multipart/form-data" class="card max-w-3xl space-y-5 p-6">
        @csrf @method('PUT')
        <div class="flex items-center gap-4">@include('public.partials.avatar', ['person' => $person, 'size' => 'h-20 w-20'])<x-dropzone class="flex-1" name="photo" label="Replace photo" accept="image/*" :max-mb="15" /></div>
        <div class="grid gap-5 sm:grid-cols-2">
            <x-select name="group" label="Group" :options="\App\Models\Person::GROUPS" :value="$person->group" />
            <x-select name="event_id" label="Event (speakers and guests)" :options="$events->pluck('title', 'id')" :value="$person->event_id" placeholder="None" />
            <x-field name="name" label="Name" :value="$person->name" required />
            <x-field name="role_title" label="Role or title" :value="$person->role_title" />
            <x-field name="organization" label="Organization" :value="$person->organization" />
            <x-field name="sort_order" type="number" label="Order" :value="$person->sort_order" />
        </div>
        <x-field name="bio" type="textarea" rows="8" label="Biography" :value="$person->bio" />
        <x-checkbox name="is_visible" label="Show on the website" :checked="$person->is_visible" />
        <div class="flex gap-3"><button class="btn-primary">Save</button><a href="{{ route('admin.people.index', ['group' => $person->group]) }}" class="btn-secondary">Cancel</a></div>
    </form>
    @can('content.publish')
        <form method="POST" action="{{ route('admin.people.destroy', $person) }}" class="mt-4" data-confirm="Remove {{ $person->name }}?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Remove</button></form>
    @endcan
</x-layouts.admin>
