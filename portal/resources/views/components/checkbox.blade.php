@props(['name', 'label', 'checked' => false, 'help' => null])
<div class="flex items-start gap-3">
    <input type="hidden" name="{{ $name }}" value="0">
    <input id="f_{{ $name }}" type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="mt-1 h-5 w-5 rounded border-slate-300 text-brand-700 focus:ring-brand-500" {{ $attributes }}>
    <div>
        <label for="f_{{ $name }}" class="text-sm font-medium text-slate-800">{!! $label !!}</label>
        @if ($help)<p class="text-xs text-slate-500">{{ $help }}</p>@endif
        @error($name)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
    </div>
</div>
