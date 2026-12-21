<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = ['number', 'user_id', 'membership_category_id', 'fee_version_id', 'application_id', 'purpose', 'total_minor', 'currency', 'issued_on', 'due_on', 'status', 'fee_snapshot', 'paid_at', 'fulfilled_at'];

    protected $casts = ['issued_on' => 'date', 'due_on' => 'date', 'fee_snapshot' => 'array', 'paid_at' => 'datetime', 'fulfilled_at' => 'datetime', 'total_minor' => 'integer'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function feeVersion(): BelongsTo
    {
        return $this->belongsTo(FeeVersion::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(PaymentAttempt::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }

    public function manualRequests(): HasMany
    {
        return $this->hasMany(ManualPaymentRequest::class);
    }

    public function isPayable(): bool
    {
        return $this->status === 'open' && $this->total_minor > 0;
    }
}
