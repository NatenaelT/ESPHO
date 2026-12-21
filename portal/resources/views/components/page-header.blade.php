@props(['title', 'subtitle' => null, 'eyebrow' => null])
<section class="border-b border-slate-200 bg-gradient-to-br from-brand-900 via-brand-800 to-brand-700 text-white">
    <div class="container-page py-12 sm:py-16">
        @if ($eyebrow)<p class="text-sm font-semibold tracking-wide text-leaf-100 uppercase">{{ $eyebrow }}</p>@endif
        <h1 class="mt-1 text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-3 max-w-2xl text-lg text-brand-100">{{ $subtitle }}</p>@endif
        {{ $slot }}
    </div>
</section>
