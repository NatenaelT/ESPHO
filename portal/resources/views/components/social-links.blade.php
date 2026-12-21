@php
    $networks = ['facebook' => 'Facebook', 'telegram' => 'Telegram', 'linkedin' => 'LinkedIn', 'x' => 'X', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'];
    $links = collect($networks)->mapWithKeys(fn ($name, $key) => [$name => \App\Models\Setting::get('social.'.$key)])
        ->filter(fn ($url) => is_string($url) && str_starts_with($url, 'https://'));
@endphp
@if ($links->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }} aria-label="Follow us">
        @foreach ($links as $name => $url)
            <li><a href="{{ $url }}" target="_blank" rel="noopener me" class="inline-flex min-h-9 items-center rounded-full border border-current/30 px-3 text-xs font-semibold hover:bg-white/10">{{ $name }}</a></li>
        @endforeach
    </ul>
@endif
