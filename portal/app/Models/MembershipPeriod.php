<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipPeriod extends Model
{
    protected $fillable = ['membership_id', 'membership_category_id', 'application_id', 'invoice_id', 'starts_on', 'ends_on', 'source'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
