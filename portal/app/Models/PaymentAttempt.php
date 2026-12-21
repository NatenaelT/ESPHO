<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentAttempt extends Model
{
    public const OPEN_STATES = ['created', 'pending'];

    protected $fillable = ['invoice_id', 'gateway', 'reference', 'idempotency_key', 'gateway_reference', 'checkout_url', 'amount_minor', 'currency', 'state', 'expires_at', 'verified_at', 'verify_attempts', 'next_verify_at', 'failure_reason', 'gateway_payload'];

    protected $casts = ['expires_at' => 'datetime', 'verified_at' => 'datetime', 'next_verify_at' => 'datetime', 'gateway_payload' => 'array', 'amount_minor' => 'integer'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function settlementItem(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(SettlementItem::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->state, self::OPEN_STATES, true);
    }
}
