<x-layouts.admin :title="$member->exists ? 'Edit '.$member->name : 'Add member'">
    <form method="POST" action="{{ $member->exists ? route('admin.members.update', $member) : route('admin.members.store') }}" class="card max-w-4xl space-y-6 p-6">
        @csrf @if ($member->exists) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-field name="title" label="Title" :value="$profile->title" placeholder="Dr" />
            <x-field name="first_name" label="First name" :value="$profile->first_name" required />
            <x-field name="middle_name" label="Father's name" :value="$profile->middle_name" />
            <x-field name="last_name" label="Last name" :value="$profile->last_name" required />
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <x-field name="email" type="email" label="Email" :value="$member->email" required />
            <x-field name="phone" type="tel" label="Phone" :value="$profile->phone" />
            <x-select name="region" label="Region" :options="array_combine(config('society.regions'), config('society.regions'))" :value="$profile->region" placeholder="Choose" />
            <x-field name="city" label="City" :value="$profile->city" />
            <x-field name="institution" label="Institution" :value="$profile->institution" />
            <x-field name="profession" label="Profession" :value="$profile->profession" />
            <x-field name="specialty" label="Specialty" :value="$profile->specialty" />
            <x-field name="license_number" label="Licence number" :value="$profile->license_number" />
        </div>
        <div class="space-y-2">
            <x-checkbox name="directory_opt_in" label="Show in the member directory" :checked="$profile->directory_opt_in" />
            <x-checkbox name="communications_opt_in" label="Receives society communications" :checked="$profile->communications_opt_in ?? true" />
            @unless ($member->exists)<x-checkbox name="send_invite" label="Email them a link to set their password" :checked="true" />@endunless
        </div>
        @unless ($member->exists)<p class="rounded-lg bg-slate-50 p-3 text-sm text-slate-600">After adding the member you can record their membership by importing it, or they can apply and pay from their account.</p>@endunless
        <div class="flex gap-2"><button class="btn-primary">{{ $member->exists ? 'Save changes' : 'Add member' }}</button><a href="{{ $member->exists ? route('admin.members.show', $member) : route('admin.members.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-layouts.admin>
