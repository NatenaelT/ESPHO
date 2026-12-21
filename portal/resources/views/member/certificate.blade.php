<x-layouts.member title="Membership certificate">
    <div class="flex items-center justify-between no-print"><h1 class="text-2xl font-bold tracking-tight text-slate-900">Membership certificate</h1>
        <button type="button" onclick="window.print()" class="btn-primary btn-sm" data-no-loading>Print / save PDF</button></div>
    <div class="mt-6 bg-white p-3 shadow-sm">
        <div class="border-4 border-double border-brand-700 px-6 py-12 text-center sm:px-16">
            <img src="{{ asset('images/logo.jpg') }}" alt="" class="mx-auto h-24 w-auto">
            <p class="mt-4 text-sm font-semibold tracking-[0.3em] text-leaf-700 uppercase">Certificate of membership</p>
            <p class="mt-6 text-slate-600">This is to certify that</p>
            <p class="mt-2 font-serif text-3xl font-bold text-slate-900 sm:text-4xl">{{ $profile->full_name }}</p>
            <p class="mt-4 text-slate-600">is a <strong>{{ $membership->category->name }}</strong> of the</p>
            <p class="mt-1 text-lg font-semibold text-brand-800">{{ config('society.name') }}</p>
            <p class="mt-6 text-sm text-slate-600">Member number <span class="font-mono font-semibold">{{ $profile->member_no }}</span> · valid until {{ local_date($membership->ends_on, 'j F Y') }}</p>
            <div class="mt-12 flex flex-wrap items-end justify-between gap-6 text-left text-sm">
                <div><div class="w-48 border-t border-slate-400 pt-1">{{ \App\Models\Setting::get('membership.certificate_signatory', 'Authorised signatory') }}</div></div>
                <div class="min-w-0 max-w-full text-right text-xs text-slate-500">Verify at<br><span class="font-mono break-all">{{ route('verify.member', $membership->verification_token) }}</span></div>
            </div>
        </div>
    </div>
</x-layouts.member>
