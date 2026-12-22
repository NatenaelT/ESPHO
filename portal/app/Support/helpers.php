<?php

use App\Models\Setting;
use App\Support\HtmlSanitizer;
use App\Support\Icons;
use App\Support\Money;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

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

if (! function_exists('is_rich_html')) {
    /** Content saved by the rich text editor is HTML; older content is Markdown. */
    function is_rich_html(?string $value): bool
    {
        return str_starts_with(ltrim((string) $value), '<');
    }
}

if (! function_exists('render_markdown')) {
    /**
     * Render editor content safely. Rich text (HTML) goes through the allow-list
     * sanitizer; Markdown is rendered with raw HTML escaped and unsafe links dropped.
     */
    function render_markdown(?string $content): string
    {
        if (is_rich_html($content)) {
            return HtmlSanitizer::clean($content);
        }

        return (string) str($content ?? '')->markdown(['html_input' => 'escape', 'allow_unsafe_links' => false]);
    }
}

if (! function_exists('rich_editor_value')) {
    /** HTML to load into the rich text editor (Markdown is converted on the fly). */
    function rich_editor_value(?string $content): string
    {
        return trim((string) $content) === '' ? '' : render_markdown($content);
    }
}

if (! function_exists('plain_text')) {
    /** Text-only version of editor content, for excerpts and previews. */
    function plain_text(?string $content, int $limit = 0): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(render_markdown($content)), ENT_QUOTES | ENT_HTML5)));

        return $limit > 0 ? Str::limit($text, $limit) : $text;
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
            'registered' => 'bg-sky-100 text-sky-800', 'confirmed' => 'bg-emerald-100 text-emerald-800', 'waitlisted' => 'bg-amber-100 text-amber-800', 'attended' => 'bg-emerald-100 text-emerald-800', 'cancelled' => 'bg-slate-200 text-slate-700',
            'in_progress' => 'bg-sky-100 text-sky-800', 'closed' => 'bg-slate-200 text-slate-700',
            'refunded' => 'bg-violet-100 text-violet-800', 'resigned' => 'bg-slate-200 text-slate-700', 'unpublished' => 'bg-slate-200 text-slate-700',
        ];
        $cls = $map[$status] ?? 'bg-slate-100 text-slate-700';
        $label = e(['waitlisted' => 'Waiting list'][$status] ?? str_replace('_', ' ', ucfirst((string) $status)));

        return "<span class=\"inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {$cls}\">{$label}</span>";
    }
}

if (! function_exists('society_contact')) {
    /** Contact details: editable in Settings, falling back to the .env values. */
    function society_contact(string $key): ?string
    {
        $v = Setting::get('contact.'.$key);

        return is_string($v) && trim($v) !== '' ? $v : config('society.contact.'.$key);
    }
}

if (! function_exists('icon')) {
    function icon(string $name, string $class = 'h-5 w-5'): HtmlString
    {
        return new HtmlString(Icons::svg($name, $class));
    }
}
