<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Settlement extends Model
{
    protected $fillable = ['batch_reference', 'gateway', 'settled_on', 'gross_minor', 'fee_minor', 'net_minor', 'bank_reference', 'status', 'notes', 'recorded_by'];

    protected $casts = ['settled_on' => 'date'];

    public function items(): HasMany
    {
        return $this->hasMany(SettlementItem::class);
    }
}
