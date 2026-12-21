@props(['url', 'title'])
@php
    $u = rawurlencode($url);
    $t = rawurlencode($title);
    $targets = [
        'Facebook' => "https://www.facebook.com/sharer/sharer.php?u={$u}",
        'Telegram' => "https://t.me/share/url?url={$u}&text={$t}",
        'LinkedIn' => "https://www.linkedin.com/sharing/share-offsite/?url={$u}",
        'X' => "https://twitter.com/intent/tweet?url={$u}&text={$t}",
        'WhatsApp' => "https://wa.me/?text={$t}%20{$u}",
    ];
@endphp
<div {{ $attributes->merge(['class' => 'no-print mt-8 border-t border-slate-200 pt-5']) }} x-data="{ copied: false }">
    <p class="text-sm font-semibold text-slate-700">Share</p>
    <div class="mt-2 flex flex-wrap gap-2">
        @foreach ($targets as $name => $href)
            <a href="{{ $href }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">{{ $name }}</a>
        @endforeach
        <button type="button" class="btn-secondary btn-sm" data-no-loading
            @click="navigator.share ? navigator.share({ title: @js($title), url: @js($url) }) : navigator.clipboard.writeText(@js($url)).then(() => copied = true)">
            <span x-text="copied ? 'Link copied' : 'Copy link'">Copy link</span>
        </button>
    </div>
</div>
