<x-layouts.public title="You are offline" :noindex="true">
    <div class="container-page py-20 text-center">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-50 text-brand-700"><x-icon name="wifi-off" class="h-8 w-8" /></span>
        <h1 class="mt-5 text-2xl font-bold text-slate-900">No connection right now</h1>
        <p class="mx-auto mt-2 max-w-md text-slate-600">Pages you opened recently are still available. This page will work again as soon as your connection is back.</p>
        <button type="button" onclick="location.reload()" class="btn-primary mt-6" data-no-loading><x-icon name="refresh-cw" class="h-4 w-4" />Try again</button>
    </div>
</x-layouts.public>
