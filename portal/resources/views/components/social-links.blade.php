@props(['size' => 'h-9 w-9'])
@php
    $networks = ['facebook' => 'Facebook', 'telegram' => 'Telegram', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'];
    $links = collect($networks)->mapWithKeys(fn ($name, $key) => [$key => [$name, \App\Models\Setting::get('social.'.$key)]])
        ->filter(fn ($v) => is_string($v[1]) && str_starts_with($v[1], 'https://'));
    $brands = require resource_path('icons/brands.php');
@endphp
@if ($links->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }} aria-label="Follow us">
        @foreach ($links as $key => [$name, $url])
            <li><a href="{{ $url }}" target="_blank" rel="noopener me" title="{{ $name }}" class="inline-flex {{ $size }} items-center justify-center rounded-full border border-current/25 hover:bg-white/10">
                <span class="sr-only">{{ $name }}</span>
                @if (isset($brands[$key]))
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="currentColor" aria-hidden="true"><path d="{{ $brands[$key] }}"/></svg>
                @else
                    <span class="text-[13px] font-bold leading-none" aria-hidden="true">in</span>
                @endif
            </a></li>
        @endforeach
    </ul>
@endif
