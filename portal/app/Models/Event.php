<?php

namespace App\Models;

use App\Models\Concerns\Publishable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Event extends Model
{
    use HasFactory, Publishable;

    public const TYPES = ['conference' => 'Conference', 'workshop' => 'Workshop', 'webinar' => 'Webinar', 'meeting' => 'Meeting'];

    protected $fillable = ['type', 'title', 'summary', 'body', 'starts_at', 'ends_at', 'location', 'is_online', 'registration_url', 'cover_media_id', 'notified_at', 'registration_mode', 'capacity', 'registration_closes_at'];

    public const REGISTRATION_MODES = ['external' => 'Link to another site (or none yet)', 'internal' => 'On this site (form on the event page)', 'none' => 'No registration'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_online' => 'boolean', 'notified_at' => 'datetime', 'registration_closes_at' => 'datetime', 'capacity' => 'integer'];

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function people(): HasMany
    {
        return $this->hasMany(Person::class)->where('is_visible', true)->orderBy('sort_order');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    /** Places taken (cancelled registrations free their place). */
    public function placesTaken(): int
    {
        return $this->registrations()->whereIn('status', ['registered', 'confirmed', 'attended'])->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->placesTaken() >= $this->capacity;
    }

    public function acceptsRegistrations(): bool
    {
        return $this->registration_mode === 'internal' && ! $this->isPast()
            && (! $this->registration_closes_at || $this->registration_closes_at->isFuture());
    }

    public function isPast(): bool
    {
        return ($this->ends_at ?? $this->starts_at)->isPast();
    }
}
