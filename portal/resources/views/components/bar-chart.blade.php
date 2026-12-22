@props(['series' => [], 'label' => 'Chart', 'height' => 160])
{{-- Lightweight bar chart (inline SVG, no library). Hover or focus a bar to see its value. --}}
@php($max = max(1, collect($series)->max('value') ?? 1))
@php($n = max(1, count($series)))
<figure {{ $attributes->merge(['class' => 'relative']) }} x-data="{ tip: null }">
    <figcaption class="sr-only">{{ $label }}</figcaption>
    <div class="flex items-end gap-1 sm:gap-1.5" style="height: {{ (int) $height }}px" role="list" aria-label="{{ $label }}">
        @foreach ($series as $i => $p)
            @php($h = $p['value'] > 0 ? max(4, round($p['value'] / $max * ($height - 24))) : 2)
            <div class="group relative flex h-full flex-1 flex-col items-center justify-end" role="listitem"
                @mouseenter="tip = {{ $i }}" @mouseleave="tip = null" @focusin="tip = {{ $i }}" @focusout="tip = null" tabindex="0" aria-label="{{ $p['label'] }}: {{ $p['display'] ?? $p['value'] }}">
                <span x-show="tip === {{ $i }}" x-cloak class="pointer-events-none absolute -top-1 z-10 -translate-y-full rounded-md bg-slate-900 px-2 py-1 text-xs font-semibold whitespace-nowrap text-white shadow">{{ $p['label'] }}: {{ $p['display'] ?? number_format($p['value']) }}</span>
                <span class="w-full rounded-t-md transition-colors {{ $loop->last ? 'bg-brand-600' : 'bg-brand-300 group-hover:bg-brand-500 group-focus:bg-brand-500' }}" style="height: {{ $h }}px"></span>
            </div>
        @endforeach
    </div>
    <div class="mt-1.5 flex gap-1 text-center text-[10px] text-slate-400 sm:gap-1.5">
        @foreach ($series as $i => $p)<span class="flex-1 truncate">{{ $n > 8 && $i % 2 ? '' : $p['short'] ?? $p['label'] }}</span>@endforeach
    </div>
</figure>
