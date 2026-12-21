<fieldset class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <legend class="mb-2 text-lg font-semibold text-slate-900">Personal details</legend>
    <x-field name="title" label="Title" :value="$profile?->title" placeholder="Dr., Prof., Mr., Ms." />
    <x-field name="first_name" label="First name" :value="$profile?->first_name" required autocomplete="given-name" />
    <x-field name="middle_name" label="Father's / middle name" :value="$profile?->middle_name" autocomplete="additional-name" />
    <x-field name="last_name" label="Last name" :value="$profile?->last_name" required autocomplete="family-name" />
    <x-field name="phone" type="tel" label="Mobile phone" :value="$profile?->phone" placeholder="+251 9…" autocomplete="tel" />
    <x-select name="region" label="Region" :options="array_combine(config('society.regions'), config('society.regions'))" :value="$profile?->region" placeholder="Select region" />
    <x-field name="city" label="City / town" :value="$profile?->city" autocomplete="address-level2" />
</fieldset>
<fieldset class="grid gap-5 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-3" x-show="typeof type === 'undefined' || type !== 'supporter'">
    <legend class="mb-2 pt-5 text-lg font-semibold text-slate-900">Professional details</legend>
    <x-field name="institution" label="Institution / workplace" :value="$profile?->institution" autocomplete="organization" />
    <x-field name="profession" label="Profession" :value="$profile?->profession" placeholder="e.g. Physician, Nurse" />
    <x-field name="specialty" label="Specialty" :value="$profile?->specialty" />
    <x-field name="license_number" label="Professional license number" :value="$profile?->license_number" help="Visible only to the membership officer." />
</fieldset>
