<?php

use App\Support\Money;
use Illuminate\Support\Carbon;

if (! function_exists('money')) {
    function money(?int $minor, string $currency = 'ETB'): string
    {
        return Money::format($minor, $currency);
    }
}

if (! function_exists('local_date')) {
    /** Display a UTC timestamp in the society's timezone. */
    function local_date($value, string $format = 'j M Y'): string
    {
        if (! $value) {
            return '—';
        }

        return Carbon::parse($value)->timezone(config('society.timezone'))->translatedFormat($format);
    }
}

if (! function_exists('render_markdown')) {
    /** Render editor Markdown safely: raw HTML is escaped, unsafe links are dropped. */
    function render_markdown(?string $markdown): string
    {
        return (string) str($markdown ?? '')->markdown(['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}

if (! function_exists('status_badge')) {
    function status_badge(?string $status): string
    {
        $map = [
            'active' => 'bg-emerald-100 text-emerald-800', 'approved' => 'bg-emerald-100 text-emerald-800', 'paid' => 'bg-emerald-100 text-emerald-800',
            'verified' => 'bg-emerald-100 text-emerald-800', 'published' => 'bg-emerald-100 text-emerald-800', 'processed' => 'bg-emerald-100 text-emerald-800', 'matched' => 'bg-emerald-100 text-emerald-800', 'clean' => 'bg-emerald-100 text-emerald-800',
            'pending' => 'bg-amber-100 text-amber-800', 'submitted' => 'bg-amber-100 text-amber-800', 'in_review' => 'bg-amber-100 text-amber-800', 'open' => 'bg-amber-100 text-amber-800',
            'reviewed' => 'bg-sky-100 text-sky-800', 'requested' => 'bg-amber-100 text-amber-800', 'created' => 'bg-slate-100 text-slate-700', 'unmatched' => 'bg-amber-100 text-amber-800',
            'needs_correction' => 'bg-orange-100 text-orange-800', 'waived' => 'bg-sky-100 text-sky-800', 'draft' => 'bg-slate-100 text-slate-700', 'new' => 'bg-sky-100 text-sky-800',
            'rejected' => 'bg-rose-100 text-rose-800', 'failed' => 'bg-rose-100 text-rose-800', 'expired' => 'bg-rose-100 text-rose-800', 'suspended' => 'bg-rose-100 text-rose-800',
            'mismatch' => 'bg-rose-100 text-rose-800', 'discrepancy' => 'bg-rose-100 text-rose-800', 'void' => 'bg-slate-200 text-slate-700', 'canceled' => 'bg-slate-200 text-slate-700',
            'refunded' => 'bg-violet-100 text-violet-800', 'resigned' => 'bg-slate-200 text-slate-700', 'unpublished' => 'bg-slate-200 text-slate-700',
        ];
        $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
        $label = e(str_replace('_', ' ', ucfirst((string) $status)));

        return "<span class=\"inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {$cls}\">{$label}</span>";
    }
}

if (! function_exists('society_contact')) {
    /** Contact details: editable in Settings, falling back to the .env values. */
    function society_contact(string $key): ?string
    {
        $v = \App\Models\Setting::get('contact.'.$key);

        return is_string($v) && trim($v) !== '' ? $v : config('society.contact.'.$key);
    }
}

if (! function_exists('icon')) {
    function icon(string $name, string $class = 'h-5 w-5'): \Illuminate\Support\HtmlString
    {
        return new \Illuminate\Support\HtmlString(\App\Support\Icons::svg($name, $class));
    }
}
