<x-layouts.member title="Membership application">
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Membership application</h1>

    @if ($application && ! $application->isEditable() && ! $canStartNew)
        <div class="card mt-6 p-6">
            <div class="flex items-center gap-3">{!! status_badge($application->state) !!}<span class="text-sm text-slate-600">Submitted {{ local_date($application->submitted_on) }} · {{ $application->category->name }}</span></div>
            <p class="mt-3 text-sm text-slate-700">
                @switch($application->state)
                    @case('submitted') Your application has been received and is waiting for review. @break
                    @case('in_review') The membership officer is reviewing your application. @break
                    @case('approved') Your application was approved. Pay your invoice to activate your membership. <a class="link" href="{{ route('member.invoices.index') }}">View invoices</a> @break
                @endswitch
            </p>
            @if ($application->documents->isNotEmpty())
                <h2 class="mt-6 text-sm font-semibold text-slate-700">Documents submitted</h2>
                <ul class="mt-2 divide-y divide-slate-100 text-sm">@foreach ($application->documents as $d)<li class="flex justify-between py-2"><span>{{ config('society.document_types')[$d->document_type] ?? $d->document_type }} — {{ $d->original_name }}</span><a class="link" href="{{ route('member.application.documents.show', $d) }}">Download</a></li>@endforeach</ul>
            @endif
        </div>
    @else
        @if ($application?->state === 'needs_correction')
            <div class="mt-6 rounded-xl border border-orange-200 bg-orange-50 p-4 text-sm text-orange-900"><p class="font-semibold">Corrections requested</p><p class="mt-1">{{ $application->decision_reason }}</p></div>
        @endif
        @if ($application?->state === 'rejected')
            <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700">Your previous application was not approved ({{ $application->decision_reason }}). You may submit a new application.</div>
        @endif

        @php($selectedType = optional($categories->firstWhere('id', (int) old('membership_category_id', $application?->membership_category_id)))->member_type ?? 'individual')
        <form method="POST" action="{{ route('member.application.save') }}" class="card mt-6 space-y-8 p-6" x-data="{ type: @js($selectedType) }">
            @csrf
            <fieldset>
                <legend class="text-lg font-semibold text-slate-900">1. Membership category</legend>
                @error('membership_category_id')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
                @foreach ($categories->groupBy('member_type') as $type => $group)
                    <h3 class="mt-4 text-sm font-semibold tracking-wide text-slate-500 uppercase">{{ config('society.member_types.'.$type.'.label', ucfirst($type)) }}</h3>
                    <div class="mt-2 grid gap-3 md:grid-cols-2">
                        @foreach ($group as $c)
                            <label class="flex cursor-pointer gap-3 rounded-xl border border-slate-200 p-4 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                <input type="radio" name="membership_category_id" value="{{ $c->id }}" class="mt-1 h-4 w-4 text-brand-700" @change="type = @js($c->member_type)" @checked((string) old('membership_category_id', $application?->membership_category_id) === (string) $c->id) required>
                                <span><span class="block font-semibold text-slate-900">{{ $c->name }}</span>
                                    <span class="block text-sm text-slate-600">{{ $c->description }}</span>
                                    <span class="mt-1 block text-sm font-medium text-brand-700">{{ $c->current_fee ? ($c->current_fee->amount_minor ? money($c->current_fee->amount_minor) : 'No fee') : 'Fee to be announced' }}@if ($c->requires_documents) · documents required @endif @if ($c->voting_rights) · voting member @endif</span>
                                    @if ($c->verification_note)<span class="mt-1 block text-xs text-slate-500">We verify: {{ $c->verification_note }}</span>@endif</span>
                            </label>
                        @endforeach
                    </div>
                @endforeach
            </fieldset>
            <fieldset x-show="type === 'organization'" x-cloak class="grid gap-5 border-t border-slate-100 pt-6 sm:grid-cols-2">
                <legend class="mb-2 pt-6 text-lg font-semibold text-slate-900">2. Organization details</legend>
                <x-field name="organization_name" label="Organization name" :value="$profile?->organization_name" autocomplete="organization" />
                <x-select name="organization_type" label="Type of organization" :options="config('society.organization_types')" :value="$profile?->organization_type" placeholder="Select type" />
                <x-field name="organization_registration_no" label="Registration / license number" :value="$profile?->organization_registration_no" />
                <x-field name="organization_website" type="url" label="Website" :value="$profile?->organization_website" placeholder="https://" />
                <x-field name="contact_role" label="Your role at the organization" :value="$profile?->contact_role" placeholder="e.g. Medical director, Partnerships lead" />
            </fieldset>
            <div class="border-t border-slate-100 pt-6">
                <p class="mb-4 text-lg font-semibold text-slate-900"><span x-text="type === 'organization' ? '3. Contact person' : '2. Your details'">2. Your details</span></p>
                @include('member.partials.profile-fields', ['profile' => $profile])
            </div>
            <div class="border-t border-slate-100 pt-6">
                <x-field name="statement" type="textarea" label="3. Brief statement (optional)" :value="$application?->statement" help="Your interest in the society and relevant experience. Do not include any patient information." />
            </div>
            <div class="rounded-lg bg-slate-50 p-4">
                <x-checkbox name="consent" label="I confirm the information is accurate and consent to its use by authorised society staff for assessing my membership." />
            </div>
            <div class="flex flex-wrap gap-3">
                <button name="action" value="save" class="btn-secondary">Save draft</button>
                @if ($application && $application->isEditable())<button name="action" value="submit" class="btn-primary">Save and submit application</button>@endif
            </div>
            @if (! $application || ! $application->isEditable())<p class="text-sm text-slate-500">Save your draft first, then upload documents and submit.</p>@endif
        </form>

        @if ($application && $application->isEditable())
            <section class="card mt-6 p-6" aria-labelledby="docs-h">
                <h2 id="docs-h" class="text-lg font-semibold text-slate-900">4. Supporting documents</h2>
                <p class="mt-1 text-sm text-slate-600">PDF, JPG or PNG, up to {{ round(config('society.uploads.max_kb') / 1024) }} MB each. Documents are stored privately and seen only by the membership officer.</p>
                @if ($application->documents->isEmpty())
                    <p class="mt-4 text-sm text-slate-500">No documents uploaded yet.</p>
                @else
                    <ul class="mt-4 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($application->documents as $d)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                                <span><span class="font-medium">{{ config('society.document_types')[$d->document_type] ?? $d->document_type }}</span> — {{ $d->original_name }} <span class="text-slate-400">({{ number_format($d->size_bytes / 1024) }} KB)</span></span>
                                <form method="POST" action="{{ route('member.application.documents.destroy', $d) }}" data-confirm="Remove this document?">@csrf @method('DELETE')<button class="btn-ghost btn-sm text-rose-700">Remove</button></form>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <form method="POST" action="{{ route('member.application.documents.store') }}" enctype="multipart/form-data" class="mt-4 grid gap-4">
                    @csrf
                    <x-select name="document_type" label="Document type" :options="config('society.document_types')" required />
                    <x-dropzone name="files[]" label="Files" accept=".pdf,.jpg,.jpeg,.png" multiple :max-mb="round(config('society.uploads.max_kb') / 1024)" help="PDF, JPG or PNG. You can select several files of the same type at once, or photograph a document with your phone" required />
                    <div><button class="btn-secondary">Upload</button></div>
                </form>
                <form method="POST" action="{{ route('member.application.submit') }}" class="mt-6 border-t border-slate-100 pt-6">
                    @csrf
                    <button class="btn-primary">Submit application for review</button>
                </form>
            </section>
        @endif
    @endif
</x-layouts.member>
