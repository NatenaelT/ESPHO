@php($type = $meta['type'])
@php($tz = config('society.timezone'))
@php($dt = fn ($v) => $v ? \Illuminate\Support\Carbon::parse($v)->timezone($tz)->format('Y-m-d\TH:i') : null)
@php($canPublish = Gate::allows('content.publish'))
<x-layouts.admin :title="$item->exists ? 'Edit '.$meta['singular'] : 'New '.$meta['singular']">
    <form method="POST" action="{{ $item->exists ? route('admin.content.update', [$type, $item->id]) : route('admin.content.store', $type) }}" enctype="multipart/form-data" class="grid gap-6 xl:grid-cols-3">
        @csrf @if ($item->exists) @method('PUT') @endif
        <div class="space-y-6 xl:col-span-2">
            <section class="card space-y-4 p-6">
                <x-field name="title" label="Title" :value="$item->title" required />
                @if (in_array($type, ['pages', 'posts']))<x-field name="excerpt" type="textarea" label="Excerpt / introduction" rows="2" :value="$item->excerpt" />@endif
                @if (in_array($type, ['events', 'resources']))<x-field name="summary" type="textarea" label="Summary" rows="2" :value="$item->summary" />@endif
                <x-rich-editor name="body" label="Content" rows="16" :value="$item->body" help="Use the toolbar for headings, colour, fonts, bold, bullets and numbering. Switch to Preview to check it. Do not include patient-identifying information." />
            </section>

            @if ($type === 'pages')
                <section class="card space-y-4 p-6" x-data="{ blocks: {{ Js::from(old('sections', $item->sections ?: [])) }} }">
                    <div class="flex items-center justify-between"><h2 class="font-semibold text-slate-900">Reusable sections</h2><button type="button" class="btn-secondary btn-sm" @click="blocks.push({heading: '', body: ''})" data-no-loading>Add section</button></div>
                    <template x-for="(b, i) in blocks" :key="i">
                        <div class="space-y-2 rounded-lg border border-slate-200 p-4">
                            <input class="input" :name="`sections[${i}][heading]`" x-model="b.heading" placeholder="Section heading" aria-label="Section heading">
                            <textarea class="input" rows="5" :name="`sections[${i}][body]`" x-model="b.body" placeholder="Section content. Markdown works: ## heading, - bullet, 1. numbered, **bold**" aria-label="Section content"></textarea>
                            <button type="button" class="btn-ghost btn-sm text-rose-700" @click="blocks.splice(i, 1)" data-no-loading>Remove</button>
                        </div>
                    </template>
                    <p x-show="blocks.length === 0" class="text-sm text-slate-500">No extra sections.</p>
                </section>
            @endif

            @if ($type === 'events')
                <section class="card grid gap-4 p-6 sm:grid-cols-2">
                    <x-field name="starts_at" type="datetime-local" label="Starts (EAT)" :value="$dt($item->starts_at)" required />
                    <x-field name="ends_at" type="datetime-local" label="Ends (EAT)" :value="$dt($item->ends_at)" />
                    <x-field name="location" label="Location" :value="$item->location" />
                    <x-checkbox name="is_online" label="Online event" :checked="$item->is_online" />
                    <div class="sm:col-span-2 grid gap-4 rounded-xl bg-slate-50 p-4 sm:grid-cols-2" x-data="{ mode: {{ Js::from(old('registration_mode', $item->registration_mode ?? 'external')) }} }">
                        <div class="sm:col-span-2"><x-select name="registration_mode" label="Registration" :options="\App\Models\Event::REGISTRATION_MODES" :value="$item->registration_mode ?? 'external'" x-model="mode" /></div>
                        <div x-show="mode === 'external'" class="sm:col-span-2"><x-field name="registration_url" type="url" label="Registration link" :value="$item->registration_url" /></div>
                        <div x-show="mode === 'internal'" x-cloak><x-field name="capacity" type="number" label="Places (leave blank for no limit)" :value="$item->capacity" min="1" /></div>
                        <div x-show="mode === 'internal'" x-cloak><x-field name="registration_closes_at" type="datetime-local" label="Registration closes (EAT)" :value="$dt($item->registration_closes_at)" /></div>
                        @if ($item->exists && ($item->registration_mode ?? '') === 'internal')<p class="text-sm sm:col-span-2"><a class="link" href="{{ route('admin.registrations.index', ['event' => $item->id]) }}">{{ $item->registrations()->count() }} registrations, view and manage them</a></p>@endif
                    </div>
                </section>
            @endif

            @if ($type === 'resources')
                <section class="card grid gap-4 p-6 sm:grid-cols-2">
                    <x-field name="authors" label="Authors" :value="$item->authors" />
                    <x-field name="year" type="number" label="Year" :value="$item->year" />
                    <x-field name="tags" label="Tags (comma separated)" :value="$item->tags" />
                    <x-field name="external_url" type="url" label="External link" :value="$item->external_url" />
                    <div class="sm:col-span-2"><x-dropzone name="file" label="File (stored privately; served via expiring links)" :max-mb="20" :help="$item->file_name ? 'Current: '.$item->file_name.'. Upload to replace it' : 'PDF, Office documents, images or ZIP up to 20 MB'" /></div>
                </section>
            @endif
        </div>

        <aside class="space-y-6">
            <section class="card space-y-4 p-6">
                <div class="flex items-center justify-between"><span class="text-sm text-slate-500">Status</span>{!! status_badge($item->status ?? 'draft') !!}</div>
                @if ($type === 'posts')<x-select name="type" label="Type" :options="\App\Models\Post::TYPES" :value="$item->type" />@endif
                @if ($type === 'events')<x-select name="type" label="Event type" :options="\App\Models\Event::TYPES" :value="$item->type" />@endif
                @if ($type === 'resources')<x-select name="type" label="Resource type" :options="\App\Models\Resource::TYPES" :value="$item->type" />@endif
                @if ($type === 'pages')
                    <x-select name="section" label="Site section" :options="\App\Models\Page::SECTIONS" :value="$item->section" />
                    <x-field name="nav_order" type="number" label="Order in section" :value="$item->nav_order ?? 0" />
                    <x-checkbox name="show_in_nav" label="Show in section navigation" :checked="$item->show_in_nav" />
                @endif
                <x-select name="visibility" label="Visibility" :options="['public' => 'Public', 'members' => 'Active members only']" :value="$item->visibility" />
                <x-select name="locale" label="Language" :options="config('society.locales')" :value="$item->locale" />
                <x-field name="slug" label="URL slug" :value="$item->slug" help="Leave blank to generate from the title." />
                <x-field name="published_at" type="datetime-local" label="Publish at (EAT)" :value="$dt($item->published_at)" help="Set a future time to schedule." />
                <x-field name="unpublish_at" type="datetime-local" label="Unpublish at (EAT)" :value="$dt($item->unpublish_at)" />
                @if (in_array($type, ['posts', 'events']))
                    @if ($item->cover)<img src="{{ $item->cover->url() }}" alt="" class="aspect-video w-full rounded-lg object-cover">@endif
                    <x-dropzone name="cover_upload" label="Upload a cover picture" accept="image/jpeg,image/png,image/webp" :max-mb="15" help="JPG, PNG or WebP. Resized automatically. Also used when the item is shared on social media" />
                    <x-select name="cover_media_id" label="…or pick one from the media library" :options="$media->pluck('original_name', 'id')->all()" :value="$item->cover_media_id" placeholder="None" />
                @endif
                <x-field name="meta_description" type="textarea" label="Search description" rows="2" :value="$item->meta_description" />
            </section>
            <section class="card space-y-2 p-6">
                <button class="btn-secondary w-full">Save {{ $item->status === 'published' ? 'changes' : 'draft' }}</button>
                @if (in_array($item->status ?? 'draft', ['draft', 'unpublished']))<button name="workflow" value="submit" class="btn-secondary w-full">Save & submit for review</button>@endif
                @if ($canPublish)
                    @if (($item->status ?? 'draft') !== 'published')<button name="workflow" value="publish" class="btn-accent w-full">Save & publish</button>@endif
                @endif
            </section>
            @if ($item->exists)
                <section class="card space-y-2 p-6">
                    @if ($canPublish && $item->status === 'published')<button form="wf-unpublish" class="btn-secondary w-full">Unpublish</button>@endif
                    @if ($item->status === 'in_review')<button form="wf-draft" class="btn-ghost w-full">Return to draft</button>@endif
                    @if ($canPublish)<button form="wf-delete" class="btn-ghost w-full text-rose-700">Delete</button>@endif
                </section>
                @isset($history)
                    <section class="card p-6 text-xs"><p class="font-semibold text-slate-700">History</p><ul class="mt-2 space-y-1 text-slate-600">@foreach ($history as $h)<li>{{ local_date($h->created_at, 'j M H:i') }} · {{ str_replace('content.', '', $h->action) }} · {{ $h->actor?->name }}</li>@endforeach</ul></section>
                @endisset
            @endif
        </aside>
    </form>
    @if ($item->exists)
        <form id="wf-unpublish" method="POST" action="{{ route('admin.content.workflow', [$type, $item->id]) }}" class="hidden">@csrf<input type="hidden" name="action" value="unpublish"></form>
        <form id="wf-draft" method="POST" action="{{ route('admin.content.workflow', [$type, $item->id]) }}" class="hidden">@csrf<input type="hidden" name="action" value="draft"></form>
        <form id="wf-delete" method="POST" action="{{ route('admin.content.destroy', [$type, $item->id]) }}" class="hidden" data-confirm="Delete this item permanently?">@csrf @method('DELETE')</form>
    @endif
</x-layouts.admin>
