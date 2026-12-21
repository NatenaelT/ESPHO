<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Leadership, speakers and guests shown on the public site. */
class Person extends Model
{
    protected $table = 'people';

    public const GROUPS = ['executive' => 'Executive committee', 'speaker' => 'Speaker', 'guest' => 'Guest of honour'];

    protected $fillable = ['group', 'name', 'slug', 'role_title', 'organization', 'bio', 'photo_media_id', 'event_id', 'sort_order', 'is_visible'];

    protected $casts = ['is_visible' => 'boolean'];

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim(preg_replace('/^(Dr|Prof|Professor|Mr|Mrs|Ms)\.?\s+/i', '', $this->name)));

        return mb_strtoupper(mb_substr($words[0] ?? '', 0, 1).mb_substr($words[1] ?? '', 0, 1));
    }
}
