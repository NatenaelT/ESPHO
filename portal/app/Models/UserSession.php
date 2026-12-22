<?php

namespace App\Models;

use App\Support\Device;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One signed-in device: who, where (approximately), when, and how it ended. */
class UserSession extends Model
{
    protected $fillable = ['user_id', 'session_id', 'device_hash', 'ip', 'user_agent', 'device_type', 'browser', 'platform', 'country_code', 'country', 'region', 'city',
        'is_new_device', 'is_new_location', 'logged_in_at', 'last_seen_at', 'ended_at', 'end_reason', 'ended_by'];

    protected $casts = ['is_new_device' => 'boolean', 'is_new_location' => 'boolean', 'logged_in_at' => 'datetime', 'last_seen_at' => 'datetime', 'ended_at' => 'datetime'];

    protected $hidden = ['session_id', 'device_hash'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function endedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }

    /** Still signed in: not ended and seen within the session lifetime. */
    public function scopeActive(Builder $q): Builder
    {
        return $q->whereNull('ended_at')->where('last_seen_at', '>=', now()->subMinutes((int) config('session.lifetime', 120)));
    }

    public function isActive(): bool
    {
        return $this->ended_at === null && $this->last_seen_at && $this->last_seen_at->gte(now()->subMinutes((int) config('session.lifetime', 120)));
    }

    public function deviceLabel(): string
    {
        return trim(($this->browser ?: 'Unknown browser').' on '.($this->platform ?: 'unknown system'));
    }

    public function deviceIcon(): string
    {
        return match ($this->device_type) {
            'mobile' => 'smartphone',
            'tablet' => 'tablet',
            default => 'monitor',
        };
    }

    public function locationLabel(): string
    {
        $parts = array_filter([$this->city, $this->region !== $this->city ? $this->region : null, $this->country]);

        return $parts ? implode(', ', array_unique($parts)) : ($this->ip && Device::isPrivateIp($this->ip) ? 'Local network' : 'Location unknown');
    }
}
