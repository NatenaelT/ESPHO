<div class="flex flex-wrap items-start justify-between gap-6">
    <div class="flex items-center gap-3">
        <img src="{{ asset('images/logo-160.jpg') }}" alt="" class="h-14 w-auto">
        <div><p class="font-bold text-slate-900">{{ config('society.name') }}</p>
            <p class="text-xs text-slate-500">{{ config('society.contact.address') }} {{ config('society.contact.email') }}</p></div>
    </div>
    <div class="text-right">
        <p class="text-2xl font-bold tracking-tight text-slate-900">{{ $docTitle }}</p>
        <p class="font-mono text-sm text-slate-700">{{ $docNumber }}</p>
    </div>
</div>
