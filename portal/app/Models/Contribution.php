<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A member's research, publication, grant or other contribution to the knowledge hub. */
class Contribution extends Model
{
    public const TYPES = [
        'publication' => ['Publication', 'Peer-reviewed article, book chapter or report', 'book-open'],
        'research' => ['Research project', 'Ongoing or completed study, registry or thesis', 'microscope'],
        'grant' => ['Grant', 'Research or programme grant applied for or awarded', 'hand-coins'],
        'presentation' => ['Presentation', 'Conference talk, poster or webinar', 'megaphone'],
        'guideline' => ['Guideline or protocol', 'Clinical guideline, SOP or protocol contribution', 'clipboard-check'],
        'case_report' => ['Case report', 'Instructive clinical case (fully de-identified)', 'stethoscope'],
        'other' => ['Other contribution', 'Training material, data set or other knowledge', 'lightbulb'],
    ];

    public const STATUSES = [
        'draft' => 'Draft', 'submitted' => 'Under review', 'changes_requested' => 'Changes requested',
        'approved' => 'Published', 'rejected' => 'Not accepted',
    ];

    public const GRANT_STATUSES = ['applied' => 'Applied', 'awarded' => 'Awarded', 'completed' => 'Completed'];

    protected $fillable = ['type', 'title', 'authors', 'abstract', 'venue', 'year', 'doi', 'url', 'keywords',
        'grant_role', 'grant_status', 'grant_amount', 'grant_currency', 'visibility'];

    protected $hidden = ['file_key'];

    protected $casts = ['submitted_at' => 'datetime', 'reviewed_at' => 'datetime', 'published_at' => 'datetime', 'grant_amount' => 'decimal:2'];

    protected static function booted(): void
    {
        static::creating(function (Contribution $c) {
            $c->slug ??= Str::limit(Str::slug($c->title), 170, '').'-'.Str::lower(Str::random(6));
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', 'approved')->whereNotNull('published_at');
    }

    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        return ($user && ($user->membership?->isActive() || $user->isStaff())) ? $q : $q->where('visibility', 'public');
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? ucfirst($this->type);
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][2] ?? 'file-text';
    }

    public function isEditable(): bool
    {
        return in_array($this->status, ['draft', 'changes_requested'], true);
    }

    public function doiUrl(): ?string
    {
        if (! $this->doi) {
            return null;
        }
        $doi = preg_replace('#^(https?://(dx\.)?doi\.org/|doi:)#i', '', trim($this->doi));

        return 'https://doi.org/'.$doi;
    }
}
