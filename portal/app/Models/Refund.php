<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = ['receipt_id', 'amount_minor', 'reason', 'status', 'requested_by', 'approved_by', 'decided_at', 'decision_note', 'external_reference', 'processed_at'];

    protected $casts = ['decided_at' => 'datetime', 'processed_at' => 'datetime', 'amount_minor' => 'integer'];

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(Receipt::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
