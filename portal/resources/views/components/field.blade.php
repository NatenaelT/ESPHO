@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'required' => false])
@php($id = $attributes->get('id', 'f_'.str_replace(['[', ']', '.'], '_', $name)))
@php($errKey = str_replace(['[', ']'], ['.', ''], $name))
<div>
    <label for="{{ $id }}" class="label">{{ $label }} @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $attributes->get('rows', 4) }}" @if($required) required @endif
            @if($help) aria-describedby="{{ $id }}_help" @endif @error($errKey) aria-invalid="true" @enderror
            {{ $attributes->except(['rows', 'id'])->merge(['class' => 'input'.($errors->has($errKey) ? ' input-error' : '')]) }}>{{ old($errKey, $value) }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" @if($type !== 'file' && $type !== 'password') value="{{ old($errKey, $value) }}" @endif @if($required) required @endif
            @if($help) aria-describedby="{{ $id }}_help" @endif @error($errKey) aria-invalid="true" @enderror
            {{ $attributes->except('id')->merge(['class' => 'input'.($errors->has($errKey) ? ' input-error' : '')]) }}>
    @endif
    @if ($help)<p id="{{ $id }}_help" class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($errKey)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
</div>
