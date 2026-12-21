<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GalleryItem extends Model
{
    public const CATEGORIES = ['art' => "Children's art", 'inspiration' => 'Our inspiration', 'care' => 'Clinical & care', 'moments' => 'Events & moments'];

    protected $fillable = ['category', 'title', 'caption', 'media_id', 'sort_order', 'is_visible'];

    protected $casts = ['is_visible' => 'boolean'];

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }
}
