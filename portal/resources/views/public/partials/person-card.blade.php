{{-- Person card with a tap-to-open biography (native <dialog>, no extra JS library). --}}
@php($id = 'bio-'.$person->id)
<li class="card flex flex-col items-center p-5 text-center">
    @include('public.partials.avatar', ['person' => $person, 'size' => $size ?? 'h-28 w-28'])
    <h3 class="mt-4 font-bold leading-tight text-slate-900">{{ $person->name }}</h3>
    @if ($person->role_title)<p class="mt-1 text-sm font-medium text-brand-700">{{ $person->role_title }}</p>@endif
    @if ($person->organization)<p class="mt-0.5 text-xs text-slate-500">{{ $person->organization }}</p>@endif
    @if ($person->bio)
        <button type="button" class="btn-ghost btn-sm mt-3" onclick="document.getElementById('{{ $id }}').showModal()" data-no-loading><x-icon name="user-round" class="h-4 w-4" />Profile</button>
        <dialog id="{{ $id }}" class="m-auto w-[min(42rem,calc(100%-2rem))] rounded-3xl p-0 text-left shadow-2xl backdrop:bg-slate-900/60" onclick="if (event.target === this) this.close()">
            <div class="flex items-start gap-4 border-b border-slate-100 p-5 sm:p-6">
                @include('public.partials.avatar', ['person' => $person, 'size' => 'h-16 w-16'])
                <div class="min-w-0 flex-1"><h3 class="text-lg font-bold text-slate-900">{{ $person->name }}</h3><p class="text-sm text-brand-700">{{ $person->role_title }}</p>@if ($person->organization)<p class="text-xs text-slate-500">{{ $person->organization }}</p>@endif</div>
                <button type="button" class="btn-ghost btn-sm px-2" onclick="this.closest('dialog').close()" data-no-loading><span class="sr-only">Close</span><x-icon name="x" /></button>
            </div>
            <div class="prose-content max-h-[60vh] overflow-y-auto p-5 text-[15px] sm:p-6">{!! render_markdown($person->bio) !!}</div>
        </dialog>
    @endif
</li>
