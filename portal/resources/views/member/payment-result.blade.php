<x-layouts.member title="Payment status">
    <div class="card mx-auto max-w-xl p-8 text-center">
        @if ($attempt->state === 'verified')
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"><svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/></svg></div>
            <h1 class="mt-4 text-2xl font-bold text-slate-900">Payment confirmed</h1>
            <p class="mt-2 text-slate-600">We verified your payment of {{ money($attempt->amount_minor, $attempt->currency) }} for invoice {{ $invoice->number }}.</p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                @if ($attempt->invoice->receipt)<a href="{{ route('member.receipts.show', $attempt->invoice->receipt) }}" class="btn-primary">View receipt</a>@endif
                <a href="{{ route('member.dashboard') }}" class="btn-secondary">Go to dashboard</a>
            </div>
        @elseif (in_array($attempt->state, ['created', 'pending']))
            <div class="mx-auto h-12 w-12 animate-spin rounded-full border-4 border-brand-200 border-t-brand-700" aria-hidden="true"></div>
            <h1 class="mt-4 text-2xl font-bold text-slate-900">Payment pending</h1>
            <p class="mt-2 text-slate-600">We have not received confirmation from the payment provider yet. This can take a few minutes. You don't need to pay again — we will keep checking and email you once it is confirmed.</p>
            <a href="{{ route('payments.return', $attempt->reference) }}" class="btn-primary mt-6">Check again</a>
        @elseif ($attempt->state === 'mismatch')
            <h1 class="text-2xl font-bold text-slate-900">We're reviewing your payment</h1>
            <p class="mt-2 text-slate-600">The payment details did not match the invoice exactly, so our finance team will review it. You don't need to pay again. Reference: <span class="font-mono">{{ $attempt->reference }}</span></p>
        @else
            <h1 class="text-2xl font-bold text-slate-900">Payment not completed</h1>
            <p class="mt-2 text-slate-600">The payment was {{ $attempt->state === 'canceled' ? 'canceled' : 'not successful' }}. No membership change was made.</p>
            <a href="{{ route('member.invoices.show', $invoice) }}" class="btn-primary mt-6">Try again</a>
        @endif
    </div>
</x-layouts.member>
