@props(['label', 'value', 'hint' => null, 'href' => null, 'tone' => 'brand'])
@php($tones = ['brand' => 'text-brand-700', 'leaf' => 'text-leaf-700', 'amber' => 'text-amber-700', 'rose' => 'text-rose-700', 'slate' => 'text-slate-900'])
@php($inner = '<p class="text-sm font-medium text-slate-500">'.e($label).'</p><p class="mt-2 text-2xl font-bold tracking-tight '.($tones[$tone] ?? $tones['brand']).'">'.e($value).'</p>'.($hint ? '<p class="mt-1 text-xs text-slate-500">'.e($hint).'</p>' : ''))
@if ($href)
    <a href="{{ $href }}" class="card block p-5 transition hover:border-brand-300 hover:shadow">{!! $inner !!}</a>
@else
    <div class="card p-5">{!! $inner !!}</div>
@endif
