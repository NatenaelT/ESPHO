<x-layouts.member :title="$item->exists ? 'Edit submission' : 'New submission'">
    <a href="{{ route('member.contributions.index') }}" class="link inline-flex items-center gap-1 text-sm"><x-icon name="chevron-right" class="h-4 w-4 rotate-180" />My contributions</a>
    <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900">{{ $item->exists ? 'Edit submission' : 'Share your work' }}</h1>
    <p class="mt-1 text-sm text-slate-600">Only the title is needed to save a draft. A reviewer checks every submission before it is published.</p>

    <form method="POST" enctype="multipart/form-data" action="{{ $item->exists ? route('member.contributions.update', $item) : route('member.contributions.store') }}"
          x-data="{ type: @js(old('type', $item->type)) }" class="card mt-6 space-y-6 p-5 sm:p-7">
        @csrf @if ($item->exists) @method('PUT') @endif

        <fieldset>
            <legend class="label">Type of contribution</legend>
            <div class="mt-1 grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (\App\Models\Contribution::TYPES as $key => [$label, $hint, $ic])
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border p-3 text-sm font-semibold" :class="type === '{{ $key }}' ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-slate-200 text-slate-700 hover:border-slate-300'">
                        <input type="radio" name="type" value="{{ $key }}" x-model="type" class="sr-only"><x-icon :name="$ic" class="h-4 w-4" />{{ $label }}
                    </label>
                @endforeach
            </div>
            @error('type')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
        </fieldset>

        <x-field name="title" label="Title" :value="$item->title" required maxlength="300" />
        <div class="grid gap-5 sm:grid-cols-[1fr_140px]">
            <x-field name="authors" label="Authors / investigators" :value="$item->authors" help="As they should be cited, e.g. Hailu A, Adam H, Arega G." />
            <x-field name="year" type="number" label="Year" :value="$item->year" min="1950" :max="now()->year + 1" />
        </div>
        <x-field name="abstract" type="textarea" rows="7" label="Abstract or short summary" :value="$item->abstract" help="Plain text. Never include names or other details that could identify a patient." />

        <div class="grid gap-5 sm:grid-cols-2">
            <div><label for="f_venue" class="label" x-text="type === 'grant' ? 'Funder' : (type === 'presentation' ? 'Conference or event' : 'Journal or publisher')">Journal or publisher</label>
                <input id="f_venue" name="venue" value="{{ old('venue', $item->venue) }}" class="input" maxlength="300">
                @error('venue')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror</div>
            <x-field name="keywords" label="Keywords" :value="$item->keywords" help="Separated by commas, e.g. ALL, supportive care, Ethiopia" />
        </div>

        <div x-show="type === 'grant'" x-cloak class="grid gap-5 rounded-2xl bg-slate-50 p-4 sm:grid-cols-4">
            <x-select name="grant_status" label="Grant status" :options="\App\Models\Contribution::GRANT_STATUSES" :value="$item->grant_status" placeholder="Choose" />
            <x-field name="grant_role" label="Your role" :value="$item->grant_role" help="e.g. Principal investigator" />
            <x-field name="grant_amount" type="number" step="0.01" min="0" label="Amount (optional)" :value="$item->grant_amount" />
            <x-select name="grant_currency" label="Currency" :options="['ETB' => 'ETB', 'USD' => 'USD', 'EUR' => 'EUR', 'GBP' => 'GBP']" :value="$item->grant_currency ?? 'ETB'" />
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <x-field name="doi" label="DOI (optional)" :value="$item->doi" placeholder="10.xxxx/xxxxx" />
            <x-field name="url" type="url" label="Link (optional)" :value="$item->url" placeholder="https://" />
        </div>

        <div>
            <x-dropzone name="file" label="Full text, poster or slides (optional)" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png" :max-mb="15" help="PDF, Word, PowerPoint or image, up to 15 MB. Only share files you have the right to share." />
            @if ($item->file_name)<p class="mt-2 flex items-center gap-2 text-sm text-slate-600"><x-icon name="file-check" class="h-4 w-4 text-emerald-600" />Attached: {{ $item->file_name }} (choose a new file to replace it)</p>@endif
        </div>

        <fieldset>
            <legend class="label">Who can see it once published?</legend>
            <div class="mt-1 grid gap-2 sm:grid-cols-2">
                @foreach (['public' => ['Everyone', 'Shown on the public knowledge hub', 'globe'], 'members' => ['Members only', 'Visible to signed-in active members', 'lock']] as $v => [$l, $h, $ic])
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-3 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                        <input type="radio" name="visibility" value="{{ $v }}" @checked(old('visibility', $item->visibility ?? 'public') === $v) class="mt-1">
                        <span><span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon :name="$ic" class="h-4 w-4" />{{ $l }}</span><span class="text-xs text-slate-500">{{ $h }}</span></span>
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-checkbox name="no_patient_data" label="I confirm this submission contains <strong>no identifiable patient information</strong> and I have the right to share it." />

        <div class="flex flex-wrap gap-3 border-t border-slate-100 pt-5">
            <button name="action" value="submit" class="btn-primary"><x-icon name="send" class="h-4 w-4" />Submit for review</button>
            <button name="action" value="draft" class="btn-secondary" formnovalidate><x-icon name="pencil" class="h-4 w-4" />Save draft</button>
        </div>
    </form>
    @if ($item->exists)
        <form method="POST" action="{{ route('member.contributions.destroy', $item) }}" class="mt-4" data-confirm="Delete this submission?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700"><x-icon name="trash-2" class="h-4 w-4" />Delete</button></form>
    @endif
</x-layouts.member>
