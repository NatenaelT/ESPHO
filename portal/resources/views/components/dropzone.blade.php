@props(['name', 'label', 'accept' => null, 'multiple' => false, 'maxMb' => 5, 'help' => null, 'required' => false])
@php($id = 'dz_'.str_replace(['[', ']', '.'], '_', $name))
@php($errKey = str_replace(['[]', '[', ']'], ['', '.', ''], $name))
{{-- Drag-and-drop file picker with previews. Works as a normal file input without JavaScript. --}}
<div x-data="{
        over: false, files: [], tooBig: false,
        pick(list) {
            this.files = [...list].map(f => ({ name: f.name, size: f.size, url: f.type.startsWith('image/') ? URL.createObjectURL(f) : null }));
            this.tooBig = [...list].some(f => f.size > {{ (int) $maxMb }} * 1024 * 1024);
        },
        drop(e) { this.over = false; if (!e.dataTransfer.files.length) return; this.$refs.input.files = e.dataTransfer.files; this.pick(this.$refs.input.files); },
        kb(n) { return n > 1048576 ? (n / 1048576).toFixed(1) + ' MB' : Math.ceil(n / 1024) + ' KB'; }
    }" {{ $attributes->only('class') }}>
    <span class="label">{{ $label }} @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</span>
    <label for="{{ $id }}" @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="drop($event)"
        :class="over ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-slate-50 hover:border-brand-400'"
        class="flex min-h-32 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 px-4 py-6 text-center transition">
        <svg class="h-8 w-8 text-brand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5"/></svg>
        <span class="text-sm font-semibold text-slate-800">Drag {{ $multiple ? 'files' : 'a file' }} here, or <span class="text-brand-700 underline">choose {{ $multiple ? 'files' : 'a file' }}</span></span>
        <span class="text-xs text-slate-500">{{ $help ?? 'Up to '.$maxMb.' MB'.($multiple ? ' each' : '') }}. On a phone you can take a photo.</span>
        <input x-ref="input" id="{{ $id }}" type="file" name="{{ $name }}" @if($accept) accept="{{ $accept }}" @endif @if($multiple) multiple @endif @if($required) required @endif
            @change="pick($event.target.files)" class="sr-only" @error($errKey) aria-invalid="true" @enderror>
    </label>
    <ul x-show="files.length" x-cloak class="mt-3 grid gap-2 sm:grid-cols-2">
        <template x-for="f in files" :key="f.name">
            <li class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-2 text-sm">
                <template x-if="f.url"><img :src="f.url" alt="" class="h-12 w-12 rounded object-cover"></template>
                <template x-if="!f.url"><span class="flex h-12 w-12 items-center justify-center rounded bg-slate-100 text-xs font-semibold text-slate-500">FILE</span></template>
                <span class="min-w-0 flex-1"><span class="block truncate font-medium" x-text="f.name"></span><span class="text-xs text-slate-500" x-text="kb(f.size)"></span></span>
            </li>
        </template>
    </ul>
    <p x-show="tooBig" x-cloak class="mt-2 text-sm text-amber-700">One or more files are larger than {{ $maxMb }} MB. Pictures are shrunk automatically; other files may be rejected.</p>
    @error($errKey)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    @error($errKey.'.*')<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
</div>
