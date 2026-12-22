@props(['name', 'label', 'value' => null, 'help' => null, 'rows' => 12, 'required' => false])
@php($id = 'f_'.str_replace(['[', ']', '.'], '_', $name))
@php($errKey = str_replace(['[', ']'], ['.', ''], $name))
@php($initial = old($errKey) !== null ? \App\Support\HtmlSanitizer::clean(rich_editor_value(old($errKey))) : rich_editor_value($value))
@php($upload = Route::has('admin.media.inline') && Gate::allows('content.edit') ? route('admin.media.inline') : null)
@php($tb = 'flex h-9 min-w-9 items-center justify-center rounded-md px-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900')
<div {{ $attributes->merge(['class' => 'rich-editor']) }}
    x-data="richEditor({ value: {{ Js::from($initial) }}, uploadUrl: {{ Js::from($upload) }} })">
    <div class="mb-1 flex flex-wrap items-end justify-between gap-2">
        <label for="{{ $id }}_area" class="label mb-0" @click="restore()">{{ $label }} @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs font-semibold" role="tablist" aria-label="Editor view">
            @foreach (['write' => ['Write', 'pencil'], 'preview' => ['Preview', 'eye'], 'html' => ['HTML', 'code']] as $m => [$t, $ic])
                <button type="button" role="tab" data-no-loading @click="setMode('{{ $m }}')" :aria-selected="(mode === '{{ $m }}').toString()"
                    :class="mode === '{{ $m }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800'" class="inline-flex items-center gap-1 rounded-md px-2.5 py-1.5"><x-icon :name="$ic" class="h-3.5 w-3.5" />{{ $t }}</button>
            @endforeach
        </div>
    </div>

    <div class="overflow-hidden rounded-lg border bg-white shadow-sm focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-200 {{ $errors->has($errKey) ? 'border-rose-500' : 'border-slate-300' }}">
        {{-- Toolbar --}}
        <div class="sticky top-0 z-10 flex flex-wrap items-center gap-0.5 border-b border-slate-200 bg-slate-50 p-1" x-show="mode === 'write'" role="toolbar" aria-label="Formatting" @mousedown="if ($event.target.closest('button')) $event.preventDefault()">
            <select class="h-9 rounded-md border-0 bg-transparent py-0 pr-7 pl-2 text-sm text-slate-700 hover:bg-slate-100 focus:ring-2 focus:ring-brand-200" aria-label="Text style"
                @change="formatBlock($event.target.value)" x-effect="$el.value = ['p','h2','h3','h4','blockquote','pre'].includes(block) ? block : 'p'">
                <option value="p">Paragraph</option><option value="h2">Heading</option><option value="h3">Subheading</option><option value="h4">Small heading</option><option value="blockquote">Quote / callout</option><option value="pre">Code</option>
            </select>
            <select class="h-9 w-28 rounded-md border-0 bg-transparent py-0 pr-7 pl-2 text-sm text-slate-700 hover:bg-slate-100 focus:ring-2 focus:ring-brand-200" aria-label="Font" @change="font($event.target.value); $event.target.value = ''">
                <option value="">Font</option>
                <option value="system-ui, sans-serif" style="font-family: system-ui">Sans serif</option>
                <option value="Georgia, Cambria, serif" style="font-family: Georgia">Serif</option>
                <option value="ui-rounded, 'Trebuchet MS', sans-serif" style="font-family: 'Trebuchet MS'">Rounded</option>
                <option value="ui-monospace, Menlo, Consolas, monospace" style="font-family: monospace">Monospace</option>
            </select>
            <select class="h-9 w-24 rounded-md border-0 bg-transparent py-0 pr-7 pl-2 text-sm text-slate-700 hover:bg-slate-100 focus:ring-2 focus:ring-brand-200" aria-label="Text size" @change="size($event.target.value); $event.target.value = ''">
                <option value="">Size</option><option value="2">Small</option><option value="3">Normal</option><option value="4">Large</option><option value="5">Larger</option><option value="6">Huge</option>
            </select>
            <span class="mx-1 h-6 w-px bg-slate-200" aria-hidden="true"></span>
            @foreach ([['bold', 'bold', 'Bold (Ctrl+B)'], ['italic', 'italic', 'Italic (Ctrl+I)'], ['underline', 'underline', 'Underline (Ctrl+U)'], ['strikeThrough', 'strikethrough', 'Strikethrough']] as [$cmd, $ic, $t])
                <button type="button" data-no-loading class="{{ $tb }}" :class="active.{{ $cmd }} && 'bg-brand-100 text-brand-800'" @click="exec('{{ $cmd }}')" title="{{ $t }}" aria-label="{{ $t }}" :aria-pressed="(!!active.{{ $cmd }}).toString()"><x-icon :name="$ic" class="h-4 w-4" /></button>
            @endforeach
            <div class="relative" @click.outside="colorsOpen = false">
                <button type="button" data-no-loading class="{{ $tb }}" @click="colorsOpen = !colorsOpen" title="Text colour and highlight" aria-label="Text colour and highlight" :aria-expanded="colorsOpen.toString()"><x-icon name="palette" class="h-4 w-4" /></button>
                <div x-show="colorsOpen" x-cloak x-transition class="absolute left-0 z-20 mt-1 w-56 rounded-xl border border-slate-200 bg-white p-3 shadow-xl">
                    <p class="text-xs font-semibold text-slate-500">Text colour</p>
                    <div class="mt-1 grid grid-cols-6 gap-1.5">
                        <template x-for="c in colors"><button type="button" data-no-loading class="h-7 w-7 rounded-md ring-1 ring-black/10" :style="`background:${c}`" @click="color(c)" :aria-label="`Colour ${c}`"></button></template>
                    </div>
                    <label class="mt-2 flex items-center gap-2 text-xs text-slate-600">Custom <input type="color" class="h-7 w-10 cursor-pointer rounded border border-slate-200" @change="color($event.target.value)"></label>
                    <p class="mt-3 text-xs font-semibold text-slate-500">Highlight</p>
                    <div class="mt-1 grid grid-cols-7 gap-1.5">
                        <template x-for="c in highlights"><button type="button" data-no-loading class="h-7 w-7 rounded-md ring-1 ring-black/10" :style="c === 'transparent' ? 'background: repeating-linear-gradient(45deg,#fff,#fff 4px,#e2e8f0 4px,#e2e8f0 8px)' : `background:${c}`" @click="highlight(c)" :aria-label="c === 'transparent' ? 'No highlight' : `Highlight ${c}`"></button></template>
                    </div>
                </div>
            </div>
            <span class="mx-1 h-6 w-px bg-slate-200" aria-hidden="true"></span>
            @foreach ([['insertUnorderedList', 'list', 'Bulleted list'], ['insertOrderedList', 'list-ordered', 'Numbered list'], ['outdent', 'indent-decrease', 'Decrease indent'], ['indent', 'indent-increase', 'Increase indent']] as [$cmd, $ic, $t])
                <button type="button" data-no-loading class="{{ $tb }}" :class="active.{{ $cmd }} && 'bg-brand-100 text-brand-800'" @click="exec('{{ $cmd }}')" title="{{ $t }}" aria-label="{{ $t }}"><x-icon :name="$ic" class="h-4 w-4" /></button>
            @endforeach
            <span class="mx-1 h-6 w-px bg-slate-200" aria-hidden="true"></span>
            @foreach ([['justifyLeft', 'align-left', 'Align left'], ['justifyCenter', 'align-center', 'Centre'], ['justifyRight', 'align-right', 'Align right'], ['justifyFull', 'align-justify', 'Justify']] as [$cmd, $ic, $t])
                <button type="button" data-no-loading class="{{ $tb }}" :class="active.{{ $cmd }} && 'bg-brand-100 text-brand-800'" @click="exec('{{ $cmd }}')" title="{{ $t }}" aria-label="{{ $t }}"><x-icon :name="$ic" class="h-4 w-4" /></button>
            @endforeach
            <span class="mx-1 h-6 w-px bg-slate-200" aria-hidden="true"></span>
            <button type="button" data-no-loading class="{{ $tb }}" @click="openLink()" title="Add or edit link" aria-label="Add or edit link"><x-icon name="link" class="h-4 w-4" /></button>
            <button type="button" data-no-loading class="{{ $tb }}" @click="imageOpen = !imageOpen; linkOpen = false" title="Insert picture" aria-label="Insert picture"><x-icon name="image-plus" class="h-4 w-4" /></button>
            <button type="button" data-no-loading class="{{ $tb }}" @click="insertTable()" title="Insert table" aria-label="Insert table"><x-icon name="table" class="h-4 w-4" /></button>
            <button type="button" data-no-loading class="{{ $tb }}" @click="exec('insertHorizontalRule')" title="Divider line" aria-label="Divider line"><x-icon name="minus" class="h-4 w-4" /></button>
            <button type="button" data-no-loading class="{{ $tb }}" @click="exec('removeFormat')" title="Clear formatting" aria-label="Clear formatting"><x-icon name="remove-formatting" class="h-4 w-4" /></button>
            <span class="mx-1 h-6 w-px bg-slate-200" aria-hidden="true"></span>
            <button type="button" data-no-loading class="{{ $tb }}" @click="exec('undo')" title="Undo (Ctrl+Z)" aria-label="Undo"><x-icon name="undo-2" class="h-4 w-4" /></button>
            <button type="button" data-no-loading class="{{ $tb }}" @click="exec('redo')" title="Redo (Ctrl+Y)" aria-label="Redo"><x-icon name="redo-2" class="h-4 w-4" /></button>
        </div>

        {{-- Link / picture bars --}}
        <div x-show="linkOpen && mode === 'write'" x-cloak class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-white p-2">
            <x-icon name="link" class="h-4 w-4 text-slate-400" />
            <input x-ref="linkInput" x-model="linkUrl" type="text" inputmode="url" class="input min-h-9 flex-1 py-1" placeholder="https://… or /p/page" aria-label="Link address" @keydown.enter.prevent="applyLink()" @keydown.escape="linkOpen = false">
            <button type="button" data-no-loading class="btn-primary btn-sm" @click="applyLink()">Apply</button>
            <button type="button" data-no-loading class="btn-ghost btn-sm" @click="linkUrl = ''; applyLink()">Remove link</button>
        </div>
        <div x-show="imageOpen && mode === 'write'" x-cloak class="flex flex-wrap items-center gap-2 border-b border-slate-200 bg-white p-2">
            @if ($upload)
                <label class="btn-secondary btn-sm cursor-pointer"><x-icon name="image-plus" class="h-4 w-4" /><span x-text="uploading ? 'Uploading…' : 'Upload a picture'"></span>
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="upload($event.target.files[0]); $event.target.value = ''"></label>
                <span class="text-xs text-slate-400">or</span>
            @endif
            <input x-model="imageUrl" type="text" inputmode="url" class="input min-h-9 flex-1 py-1" placeholder="Paste a picture address (https://…)" aria-label="Picture address" @keydown.enter.prevent="insertImage()">
            <button type="button" data-no-loading class="btn-primary btn-sm" @click="insertImage()">Insert</button>
            <p x-show="error" x-text="error" class="w-full text-xs text-rose-700"></p>
        </div>

        <div x-ref="editor" id="{{ $id }}_area" x-show="mode === 'write'" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $label }}"
            @if($help) aria-describedby="{{ $id }}_help" @endif
            @input="sync()" @keyup="refreshState()" @mouseup="refreshState()"
            class="prose-content max-h-[70vh] overflow-y-auto px-4 py-3 text-base focus:outline-none" style="min-height: {{ max(4, (int) $rows) * 1.6 }}rem"></div>
        <div x-show="mode === 'preview'" x-cloak class="max-h-[70vh] overflow-y-auto bg-slate-50 p-4">
            <p class="mb-2 text-xs font-semibold tracking-wide text-slate-400 uppercase">Preview: how visitors will see it</p>
            <div class="prose-content rounded-lg bg-white p-4 ring-1 ring-slate-200" x-html="safe(html) || '<p class=&quot;text-slate-400&quot;>Nothing written yet.</p>'"></div>
        </div>
        <textarea x-show="mode === 'html'" x-cloak x-model="html" @input="fromSource()" class="block w-full border-0 px-4 py-3 font-mono text-xs text-slate-800 focus:ring-0" style="min-height: {{ max(4, (int) $rows) * 1.6 }}rem" aria-label="{{ $label }} (HTML)" spellcheck="false"></textarea>
        <div class="flex items-center justify-between border-t border-slate-100 bg-slate-50 px-3 py-1 text-xs text-slate-400">
            <span>Tip: drag a picture in, or paste from Word or Google Docs.</span>
            <span x-text="`${words} words`"></span>
        </div>
    </div>
    <textarea name="{{ $name }}" class="hidden" x-model="html" @if($required) data-required @endif></textarea>
    @if ($help)<p id="{{ $id }}_help" class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($errKey)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
</div>
