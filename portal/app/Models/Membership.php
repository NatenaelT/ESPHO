<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Membership extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'active', 'expired', 'suspended', 'resigned'];

    protected $fillable = ['user_id', 'membership_category_id', 'status', 'starts_on', 'ends_on', 'activation_reason', 'verification_token', 'last_reminder_at'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'last_reminder_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function periods(): HasMany
    {
        return $this->hasMany(MembershipPeriod::class)->orderByDesc('starts_on');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->ends_on && $this->ends_on->endOfDay()->isFuture();
    }

    public function daysRemaining(): ?int
    {
        return $this->ends_on ? (int) now(config('society.timezone'))->startOfDay()->diffInDays($this->ends_on, false) : null;
    }
}
