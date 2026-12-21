<x-layouts.member :title="'Receipt '.$receipt->number">
    <div class="flex items-center justify-between no-print">
        <a href="{{ route('member.invoices.index') }}" class="link text-sm">← Invoices & receipts</a>
        <button type="button" onclick="window.print()" class="btn-secondary btn-sm" data-no-loading>Print / save PDF</button>
    </div>
    <article class="card mt-4 p-6 sm:p-8">
        @include('member.partials.invoice-doc', ['docTitle' => 'Receipt', 'docNumber' => $receipt->number])
        <dl class="mt-8 grid gap-4 text-sm sm:grid-cols-3">
            <div><dt class="text-slate-500">Received from</dt><dd class="font-medium">{{ $receipt->user->profile?->full_name ?? $receipt->user->name }}</dd>@if ($receipt->user->profile?->member_no)<dd class="font-mono text-slate-500">{{ $receipt->user->profile->member_no }}</dd>@endif</div>
            <div><dt class="text-slate-500">Date</dt><dd>{{ local_date($receipt->issued_at, 'j M Y H:i') }} EAT</dd></div>
            <div><dt class="text-slate-500">Payment method</dt><dd>{{ ['chapa_v2' => 'Chapa online payment', 'chapa_v1' => 'Chapa online payment', 'bank_transfer' => 'Bank transfer', 'fake' => 'Test payment'][$receipt->method] ?? $receipt->method }}</dd></div>
        </dl>
        <div class="mt-6 overflow-x-auto"><table class="table">
            <thead><tr><th>For invoice</th><th>Description</th><th class="text-right">Amount</th></tr></thead>
            <tbody class="divide-y divide-slate-100">@foreach ($receipt->invoice->items as $item)<tr><td class="font-mono">{{ $receipt->invoice->number }}</td><td>{{ $item->description }}</td><td class="text-right">{{ money($item->amount_minor, $receipt->currency) }}</td></tr>@endforeach</tbody>
            <tfoot><tr><td colspan="2" class="text-right font-semibold">Amount received</td><td class="text-right text-lg font-bold">{{ money($receipt->amount_minor, $receipt->currency) }}</td></tr></tfoot>
        </table></div>
        @if ($footer = \App\Models\Setting::get('finance.receipt_footer'))<p class="mt-6 border-t border-slate-100 pt-4 text-xs text-slate-500">{{ $footer }}</p>@endif
    </article>
</x-layouts.member>
