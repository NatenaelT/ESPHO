<x-layouts.member title="Membership card">
    <div class="flex items-center justify-between no-print"><h1 class="text-2xl font-bold tracking-tight text-slate-900">Digital membership card</h1>
        <button type="button" onclick="window.print()" class="btn-secondary btn-sm" data-no-loading>Print</button></div>
    @php($verifyUrl = route('verify.member', $membership->verification_token))
    <div class="mt-6 flex justify-center">
        <div class="w-full max-w-md overflow-hidden rounded-3xl bg-gradient-to-br from-brand-800 via-brand-700 to-leaf-600 p-6 text-white shadow-xl" style="aspect-ratio: 1.586 / 1">
            <div class="flex h-full flex-col">
                <div class="flex items-center gap-3"><img src="{{ asset('images/logo-160.jpg') }}" alt="" class="h-10 w-auto rounded bg-white p-0.5"><div class="leading-tight"><p class="font-bold">{{ config('society.short_name') }}</p><p class="text-[10px] text-brand-100">{{ config('society.name') }}</p></div></div>
                <div class="mt-auto">
                    <p class="text-xs tracking-wide text-brand-100 uppercase">{{ $membership->category->name }}</p>
                    <p class="text-xl font-bold">{{ $profile->full_name }}</p>
                    <div class="mt-2 flex items-end justify-between text-sm">
                        <div><p class="text-[10px] text-brand-100 uppercase">Member no.</p><p class="font-mono font-semibold">{{ $profile->member_no }}</p></div>
                        <div class="text-right"><p class="text-[10px] text-brand-100 uppercase">Valid until</p><p class="font-semibold">{{ local_date($membership->ends_on) }}</p></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="card mx-auto mt-6 max-w-md p-4 text-sm">
        <p class="font-medium text-slate-900">Verification link</p>
        <p class="mt-1 text-slate-600">Anyone with this link can confirm your membership is current. It shows only your name, member number, category and expiry date.</p>
        <p class="mt-2 break-all font-mono text-xs"><a class="link" href="{{ $verifyUrl }}">{{ $verifyUrl }}</a></p>
    </div>
</x-layouts.member>
