<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Event extends Model
{
    use HasFactory, Publishable;

    public const TYPES = ['conference' => 'Conference', 'workshop' => 'Workshop', 'webinar' => 'Webinar', 'meeting' => 'Meeting'];

    protected $fillable = ['type', 'title', 'summary', 'body', 'starts_at', 'ends_at', 'location', 'is_online', 'registration_url', 'cover_media_id', 'notified_at'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_online' => 'boolean', 'notified_at' => 'datetime'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function people(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Person::class)->where('is_visible', true)->orderBy('sort_order');
    }

    public function isPast(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }
}
