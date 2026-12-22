<x-layouts.admin :title="$r->exists ? 'Edit registration' : 'Add registration'">
    <form method="POST" action="{{ $r->exists ? route('admin.registrations.update', $r) : route('admin.registrations.store') }}" class="card grid max-w-3xl gap-4 p-6 sm:grid-cols-2">
        @csrf @if ($r->exists) @method('PUT') @endif
        <div class="sm:col-span-2"><x-select name="event_id" label="Event" :options="$events" :value="$r->event_id" placeholder="Choose an event" required /></div>
        <x-field name="name" label="Full name" :value="$r->name" required />
        <x-field name="email" type="email" label="Email" :value="$r->email" required />
        <x-field name="phone" label="Phone" :value="$r->phone" />
        <x-field name="organization" label="Organization" :value="$r->organization" />
        <x-field name="profession" label="Profession" :value="$r->profession" />
        <x-select name="status" label="Status" :options="\App\Models\EventRegistration::STATUSES" :value="$r->status" />
        <div class="sm:col-span-2"><x-field name="notes" type="textarea" rows="3" label="Notes" :value="$r->notes" /></div>
        <div class="sm:col-span-2"><x-checkbox name="notify" :label="$r->exists ? 'Email the person if the status changes' : 'Email a confirmation to the person'" :checked="true" /></div>
        <div class="flex gap-2 sm:col-span-2"><button class="btn-primary">Save</button><a href="{{ $r->exists ? route('admin.registrations.show', $r) : route('admin.registrations.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-layouts.admin>
