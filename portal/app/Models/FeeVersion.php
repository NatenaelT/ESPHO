<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'membership_category_id', 'amount_minor', 'currency', 'effective_from', 'effective_to', 'billing_period',
        'period_months', 'grace_days', 'late_renewal_policy', 'notes', 'created_by',
    ];

    protected $casts = ['effective_from' => 'date', 'effective_to' => 'date', 'amount_minor' => 'integer'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function snapshot(): array
    {
        return $this->only(['id', 'amount_minor', 'currency', 'billing_period', 'period_months', 'grace_days', 'late_renewal_policy'])
            + ['effective_from' => $this->effective_from?->toDateString(), 'category' => $this->category?->name];
    }
}
