<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EventRegistration extends Model
{
    public const STATUSES = ['registered' => 'Registered', 'confirmed' => 'Confirmed', 'waitlisted' => 'Waiting list', 'attended' => 'Attended', 'cancelled' => 'Cancelled'];

    protected $fillable = ['event_id', 'user_id', 'reference', 'name', 'email', 'phone', 'organization', 'profession', 'notes', 'status'];

    protected static function booted(): void
    {
        static::creating(fn (self $r) => $r->reference ??= 'R-'.strtoupper(Str::random(7)));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
