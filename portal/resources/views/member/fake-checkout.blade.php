<x-layouts.public title="Test checkout" :noindex="true">
    <div class="container-page max-w-lg py-16">
        <div class="card p-8">
            <p class="rounded-lg bg-amber-100 px-3 py-2 text-xs font-semibold text-amber-900">DEVELOPMENT ONLY — simulated payment gateway. No money moves.</p>
            <h1 class="mt-4 text-2xl font-bold">Pay {{ money($attempt->amount_minor, $attempt->currency) }}</h1>
            <p class="text-sm text-slate-600">Invoice {{ $attempt->invoice->number }} · reference {{ $attempt->reference }}</p>
            <form method="POST" action="{{ route('payments.fake.complete', $attempt->gateway_reference) }}" class="mt-6 grid gap-3">
                @csrf
                <button name="outcome" value="SUCCESS" class="btn-accent">Simulate success</button>
                <button name="outcome" value="PENDING" class="btn-secondary">Simulate pending</button>
                <button name="outcome" value="FAILED" class="btn-secondary">Simulate failure</button>
                <button name="outcome" value="CANCELLED" class="btn-secondary">Cancel</button>
            </form>
        </div>
    </div>
</x-layouts.public>
