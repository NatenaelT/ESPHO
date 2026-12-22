<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ContactMessage extends Model
{
    protected $fillable = ['user_id', 'kind', 'name', 'email', 'subject', 'message', 'status', 'handled_by', 'reference', 'topic', 'priority', 'access_token', 'last_reply_at'];

    protected $casts = ['last_reply_at' => 'datetime'];

    protected $hidden = ['access_token'];

    public const TOPICS = [
        'membership' => 'Membership and applications',
        'payments' => 'Payments, invoices and receipts',
        'account' => 'Signing in and my account',
        'knowledge' => 'Knowledge hub and research',
        'events' => 'Events and registration',
        'website' => 'Website problem or suggestion',
        'other' => 'Something else',
    ];

    public const PRIORITIES = ['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'];

    protected static function booted(): void
    {
        static::creating(function (self $m) {
            $m->reference ??= 'T-'.strtoupper(Str::random(7));
            $m->access_token ??= Str::random(40);
        });
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->oldest();
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function guestUrl(): string
    {
        return route('help.ticket.show', ['reference' => $this->reference, 'token' => $this->access_token]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
