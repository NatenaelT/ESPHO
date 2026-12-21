<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ManualPaymentRequest extends Model
{
    protected $fillable = ['invoice_id', 'kind', 'bank_reference', 'amount_minor', 'paid_on', 'proof_file_key', 'proof_mime', 'explanation', 'submitted_by', 'reviewed_by', 'reviewed_at', 'review_note', 'approved_by', 'decided_at', 'decision_note', 'status'];

    protected $casts = ['paid_on' => 'date', 'reviewed_at' => 'datetime', 'decided_at' => 'datetime', 'amount_minor' => 'integer'];

    protected $hidden = ['proof_file_key'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
