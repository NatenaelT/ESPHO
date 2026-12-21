@props(['name', 'label', 'options' => [], 'value' => null, 'placeholder' => null, 'required' => false, 'help' => null])
@php($id = 'f_'.str_replace(['[', ']', '.'], '_', $name))
@php($current = (string) old($name, $value))
<div>
    <label for="{{ $id }}" class="label">{{ $label }} @if($required)<span class="text-rose-600" aria-hidden="true">*</span>@endif</label>
    <select id="{{ $id }}" name="{{ $name }}" @if($required) required @endif @error($name) aria-invalid="true" @enderror {{ $attributes->merge(['class' => 'input'.($errors->has($name) ? ' input-error' : '')]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected($current === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if ($help)<p class="mt-1 text-xs text-slate-500">{{ $help }}</p>@endif
    @error($name)<p class="mt-1 text-sm text-rose-700">{{ $message }}</p>@enderror
</div>
