<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\FeeVersion;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Removes placeholder / demo-labelled wording that leaked onto the live site:
 * the "(sample)" suffixes and "(Sample text ... to be approved)" disclaimers on
 * membership categories, the placeholder membership intro, and any still-published
 * page or post that is explicitly marked as placeholder / sample content.
 *
 * Idempotent: running it twice changes nothing after the first pass.
 */
class TidyPublicContent extends Command
{
    protected $signature = 'content:tidy {--dry-run : Show what would change without saving}';

    protected $description = 'Strip placeholder and demo-sample wording from public content';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $changed = 0;

        // 1. Membership categories: drop the "(sample)" name suffix and the
        //    "(Sample text ...)" / "DEMO" disclaimers, keeping the real descriptions.
        foreach (MembershipCategory::all() as $c) {
            $before = [$c->name, $c->description, $c->eligibility, $c->benefits, $c->verification_note];

            $c->name = $this->stripSample($c->name);
            $c->description = $this->stripSample($c->description);
            $c->eligibility = $this->stripSample($c->eligibility);
            $c->benefits = $this->stripSample($c->benefits);
            $c->verification_note = $this->stripSample($c->verification_note);

            if ($before !== [$c->name, $c->description, $c->eligibility, $c->benefits, $c->verification_note]) {
                $this->line("category: {$c->slug} -> {$c->name}");
                $changed++;
                if (! $dry) {
                    $c->save();
                }
            }
        }

        // 2. Fee-version demo notes.
        foreach (FeeVersion::whereNotNull('notes')->get() as $fv) {
            if (Str::contains($fv->notes, ['DEMO', 'Sample', 'replace with the approved'])) {
                $this->line("fee note cleared: category {$fv->membership_category_id}");
                $changed++;
                if (! $dry) {
                    $fv->update(['notes' => null]);
                }
            }
        }

        // 3. Membership intro page: replace the placeholder body with real text.
        $intro = Page::where('slug', 'membership')->first();
        if ($intro && Str::contains((string) $intro->body, ['Placeholder.', 'Sample content', 'must be supplied'])) {
            $this->line('membership intro: replaced placeholder body');
            $changed++;
            if (! $dry) {
                $intro->update([
                    'excerpt' => 'Join the community working to give every child in Ethiopia with cancer or a blood disorder the best possible care.',
                    'body' => "Membership is open to the professionals, organizations and supporters who make up Ethiopia's pediatric hematology and oncology community.\n\n".
                        'Choose the category that fits you below to see who can join, what it includes and the annual dues. '.
                        'Applying online takes about ten minutes, and dues are paid in Ethiopian birr through telebirr, CBE Birr or card.',
                ]);
            }
        }

        // 4. Any other page carrying the placeholder blockquote: strip the blockquote and
        //    keep the real content; unpublish only if nothing real is left behind.
        $pages = Page::where('slug', '!=', 'membership')
            ->where(fn ($q) => $q->where('body', 'like', '%Placeholder.%')->orWhere('body', 'like', '%must be supplied and approved%'))
            ->get();
        foreach ($pages as $p) {
            $clean = $this->stripPlaceholderBlockquote((string) $p->body);

            // "Sample content for X." with nothing else is not real content.
            $isEmpty = $clean === '' || preg_match('/^Sample content for .+\.$/u', $clean) === 1;

            if ($isEmpty && $p->status === 'published') {
                $this->line("page unpublished (placeholder only): {$p->slug}");
                $changed++;
                if (! $dry) {
                    $p->update(['status' => 'unpublished']);
                }
            } elseif (! $isEmpty && $clean !== (string) $p->body) {
                $this->line("page placeholder note removed: {$p->slug}");
                $changed++;
                if (! $dry) {
                    $p->update(['body' => $clean]);
                }
            }
        }

        // 5. Any published demo "Sample ..." posts/events/resources left over.
        foreach ([Post::class, Event::class, Resource::class] as $model) {
            foreach ($model::where('status', 'published')->where('title', 'like', 'Sample %')->get() as $row) {
                $this->line("{$model} unpublished (sample): {$row->title}");
                $changed++;
                if (! $dry) {
                    $row->update(['status' => 'unpublished']);
                }
            }
        }

        $this->info(($dry ? '[dry-run] ' : '')."Done. {$changed} item(s) ".($dry ? 'would change' : 'updated').'.');

        return self::SUCCESS;
    }

    /** Remove "(sample)" labels and "(Sample text ...)" / DEMO disclaimers, then tidy whitespace. */
    private function stripSample(?string $text): ?string
    {
        if ($text === null || $text === '') {
            return $text;
        }

        // Parenthetical disclaimers like "(Sample text – to be approved.)" or "(sample)".
        $text = preg_replace('/\s*\((?:sample|Sample text|DEMO)[^)]*\)/u', '', $text);
        // Any leftover standalone "DEMO ..." note lines.
        $text = preg_replace('/^\s*DEMO\b.*$/um', '', $text);
        // Collapse the blank lines a removed block leaves behind.
        $text = preg_replace("/\n{3,}/", "\n\n", $text);

        return trim($text);
    }

    /** Remove the leading "> **Placeholder.** This text must be supplied ..." blockquote. */
    private function stripPlaceholderBlockquote(string $body): string
    {
        $body = preg_replace('/^>\s*\*\*Placeholder\.\*\*[^\n]*\n*/um', '', $body);
        $body = preg_replace('/^>?\s*Placeholder\.[^\n]*must be supplied[^\n]*\n*/um', '', $body);
        $body = preg_replace("/\n{3,}/", "\n\n", $body);

        return trim($body);
    }
}
