<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    use HasFactory, Publishable;

    public const TYPES = ['news' => 'News', 'announcement' => 'Announcement'];

    protected $casts = ['notified_at' => 'datetime'];

    protected $fillable = ['type', 'title', 'excerpt', 'body', 'cover_media_id', 'source', 'external_id', 'external_url', 'notified_at'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }
}
