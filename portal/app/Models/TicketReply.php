<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketReply extends Model
{
    protected $fillable = ['contact_message_id', 'user_id', 'body', 'is_staff', 'is_internal'];

    protected $casts = ['is_staff' => 'boolean', 'is_internal' => 'boolean'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ContactMessage::class, 'contact_message_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
