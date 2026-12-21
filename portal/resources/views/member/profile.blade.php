<x-layouts.member title="Profile">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Profile</h1>
    <form method="POST" action="{{ route('member.profile.update') }}" class="card mt-6 space-y-6 p-6">
        @csrf @method('PUT')
        @include('member.partials.profile-fields', ['profile' => $profile])
        <div class="space-y-3 border-t border-slate-100 pt-5">
            <x-checkbox name="directory_opt_in" label="List me in the members' directory" :checked="$profile->directory_opt_in" help="Only your name, institution, specialty and region are shown, and only to active members." />
            <x-checkbox name="communications_opt_in" label="Send me society news and event announcements" :checked="$profile->communications_opt_in ?? true" help="Service messages about your membership and payments are always sent." />
        </div>
        <button class="btn-primary">Save profile</button>
    </form>

    <form method="POST" action="{{ route('member.password.update') }}" class="card mt-6 grid gap-5 p-6 sm:grid-cols-3">
        @csrf @method('PUT')
        <h2 class="text-lg font-semibold text-slate-900 sm:col-span-3">Change password</h2>
        <x-field name="current_password" type="password" label="Current password" required autocomplete="current-password" />
        <x-field name="password" type="password" label="New password" required autocomplete="new-password" />
        <x-field name="password_confirmation" type="password" label="Confirm new password" required autocomplete="new-password" />
        <div class="sm:col-span-3"><button class="btn-secondary">Update password</button></div>
    </form>
</x-layouts.member>
