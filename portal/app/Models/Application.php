<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasFactory;

    public const STATES = ['draft', 'submitted', 'in_review', 'needs_correction', 'approved', 'rejected'];

    public const EDITABLE = ['draft', 'needs_correction'];

    protected $fillable = ['user_id', 'membership_category_id', 'type', 'state', 'profile_snapshot', 'statement', 'submitted_on', 'reviewer_id', 'decided_at', 'decision_reason'];

    protected $casts = ['profile_snapshot' => 'array', 'submitted_on' => 'datetime', 'decided_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function isEditable(): bool
    {
        return in_array($this->state, self::EDITABLE, true);
    }
}
