<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginFailure extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['email', 'user_id', 'ip', 'user_agent', 'country_code'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
