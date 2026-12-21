<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Draft -> in_review -> published / unpublished workflow with scheduled visibility
 * and public / members-only visibility.
 */
trait Publishable
{
    public const PUBLISH_STATES = ['draft', 'in_review', 'published', 'unpublished'];

    public function initializePublishable(): void
    {
        $this->mergeCasts(['published_at' => 'datetime', 'unpublish_at' => 'datetime']);
        $this->mergeFillable(['slug', 'locale', 'status', 'visibility', 'published_at', 'unpublish_at', 'meta_description', 'author_id', 'publisher_id']);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** Live now: published, start time reached and not past unpublish time. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('status', 'published')
            ->where(fn ($w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('unpublish_at')->orWhere('unpublish_at', '>', now()));
    }

    /** Restrict to what the given viewer may see. */
    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        $canSeeMembers = $user && ($user->membership?->isActive() || $user->isStaff());

        return $canSeeMembers ? $q : $q->where('visibility', 'public');
    }

    public function scopeLocale(Builder $q, ?string $locale = null): Builder
    {
        return $q->where('locale', $locale ?? app()->getLocale());
    }

    public function isLive(): bool
    {
        return $this->status === 'published'
            && (! $this->published_at || $this->published_at->lte(now()))
            && (! $this->unpublish_at || $this->unpublish_at->gt(now()));
    }

    public function isScheduled(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->isFuture();
    }

    public static function uniqueSlug(string $title, string $locale = 'en', ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: Str::lower(Str::random(8));
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->where('locale', $locale)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
