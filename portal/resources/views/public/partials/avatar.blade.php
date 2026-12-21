@php($size = $size ?? 'h-24 w-24')
@if ($person->photo)
    <img src="{{ $person->photo->url() }}" alt="{{ $person->name }}" loading="lazy" decoding="async" class="{{ $size }} mx-auto rounded-full object-cover object-top ring-4 ring-white shadow-md">
@else
    <span class="{{ $size }} mx-auto flex items-center justify-center rounded-full bg-brand-100 text-xl font-bold text-brand-700 ring-4 ring-white shadow-md" aria-hidden="true">{{ $person->initials() }}</span>
@endif
