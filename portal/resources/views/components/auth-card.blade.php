@props(['title', 'subtitle' => null])
<x-layouts.public :title="$title" :noindex="true">
    <div class="container-page flex justify-center py-12 sm:py-16">
        <div class="w-full max-w-md">
            <div class="card p-6 sm:p-8">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
                @if ($subtitle)<p class="mt-1 text-sm text-slate-600">{{ $subtitle }}</p>@endif
                <div class="mt-6"><x-flash />{{ $slot }}</div>
            </div>
            @isset($footer)<div class="mt-6 text-center text-sm text-slate-600">{{ $footer }}</div>@endisset
        </div>
    </div>
</x-layouts.public>
