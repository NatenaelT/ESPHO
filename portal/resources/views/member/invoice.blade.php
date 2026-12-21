<x-layouts.member :title="'Invoice '.$invoice->number">
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('member.invoices.index') }}" class="link text-sm">← All invoices</a>
        <button type="button" onclick="window.print()" class="btn-secondary btn-sm" data-no-loading>Print / save PDF</button>
    </div>

    <article class="card mt-4 p-6 sm:p-8">
        @include('member.partials.invoice-doc', ['docTitle' => 'Invoice', 'docNumber' => $invoice->number])
        <dl class="mt-8 grid gap-4 text-sm sm:grid-cols-4">
            <div><dt class="text-slate-500">Billed to</dt><dd class="font-medium">{{ auth()->user()->profile?->full_name ?? auth()->user()->name }}</dd><dd class="text-slate-500">{{ auth()->user()->email }}</dd></div>
            <div><dt class="text-slate-500">Issued</dt><dd>{{ local_date($invoice->issued_on) }}</dd></div>
            <div><dt class="text-slate-500">Due</dt><dd>{{ local_date($invoice->due_on) }}</dd></div>
            <div><dt class="text-slate-500">Status</dt><dd>{!! status_badge($invoice->status) !!}</dd></div>
        </dl>
        <div class="mt-6 overflow-x-auto"><table class="table">
            <thead><tr><th>Description</th><th class="text-right">Qty</th><th class="text-right">Amount</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach ($invoice->items as $item)<tr><td>{{ $item->description }}</td><td class="text-right">{{ $item->quantity }}</td><td class="text-right">{{ money($item->amount_minor, $invoice->currency) }}</td></tr>@endforeach</tbody>
            <tfoot><tr><td colspan="2" class="text-right font-semibold">Total</td><td class="text-right text-lg font-bold">{{ money($invoice->total_minor, $invoice->currency) }}</td></tr></tfoot>
        </table></div>
        @if ($invoice->receipt)<p class="mt-4 text-sm">Paid — receipt <a class="link font-mono" href="{{ route('member.receipts.show', $invoice->receipt) }}">{{ $invoice->receipt->number }}</a></p>@endif
    </article>

    @if ($invoice->isPayable())
        <div class="mt-6 grid gap-6 lg:grid-cols-2 no-print">
            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Pay online</h2>
                <p class="mt-1 text-sm text-slate-600">You'll be taken to Chapa's secure checkout to pay with telebirr, CBE Birr, M-Pesa, cards or other enabled methods. We never see or store your card or wallet details.</p>
                @error('payment')<p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $message }}</p>@enderror
                <form method="POST" action="{{ route('member.invoices.pay', $invoice) }}" class="mt-4">@csrf<button class="btn-accent w-full sm:w-auto">Pay {{ money($invoice->total_minor, $invoice->currency) }} with Chapa</button></form>
            </section>
            <section class="card p-6">
                <h2 class="text-lg font-semibold text-slate-900">Pay by bank transfer</h2>
                @if ($pendingTransfer)
                    <p class="mt-2 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-900">Your transfer (reference {{ $pendingTransfer->bank_reference }}) was submitted on {{ local_date($pendingTransfer->created_at) }} and is being verified by the finance team.</p>
                @elseif ($bankInstructions)
                    <div class="prose-content mt-2 text-sm">{!! render_markdown($bankInstructions) !!}</div>
                    <form method="POST" action="{{ route('member.invoices.transfer', $invoice) }}" enctype="multipart/form-data" class="mt-4 grid gap-4 sm:grid-cols-2">
                        @csrf
                        <x-field name="bank_reference" label="Bank transaction reference" required />
                        <x-field name="amount" label="Amount paid (ETB)" :value="\App\Support\Money::toMajorString($invoice->total_minor)" inputmode="decimal" required />
                        <x-field name="paid_on" type="date" label="Date paid" required :max="now(config('society.timezone'))->toDateString()" />
                        <x-dropzone name="proof" label="Proof of payment" accept=".pdf,.jpg,.jpeg,.png" help="Bank slip or screenshot: PDF, JPG or PNG" required />
                        <div class="sm:col-span-2"><button class="btn-secondary">Submit transfer for verification</button></div>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-500">Bank transfer details have not been published yet. Please pay online or contact the society.</p>
                @endif
            </section>
        </div>
    @endif
</x-layouts.member>
