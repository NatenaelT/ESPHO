<a href="{{ route('events.show', $event->slug) }}" class="card flex gap-4 p-4 hover:border-brand-300">
    <div class="flex w-16 flex-none flex-col items-center justify-center rounded-xl bg-brand-50 py-2 text-brand-800">
        <span class="text-xs font-semibold uppercase">{{ local_date($event->starts_at, 'M') }}</span>
        <span class="text-2xl font-bold leading-none">{{ local_date($event->starts_at, 'd') }}</span>
        <span class="text-[10px] text-brand-600">{{ local_date($event->starts_at, 'Y') }}</span>
    </div>
    <div class="min-w-0">
        <p class="text-xs font-semibold tracking-wide text-leaf-700 uppercase">{{ \App\Models\Event::TYPES[$event->type] ?? $event->type }}</p>
        <p class="font-semibold text-slate-900">{{ $event->title }}</p>
        <p class="mt-0.5 text-sm text-slate-500">{{ local_date($event->starts_at, 'D j M, H:i') }} · {{ $event->is_online ? 'Online' : ($event->location ?? 'Location to be announced') }}</p>
    </div>
</a>
