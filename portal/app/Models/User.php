<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'locale', 'terms_accepted_at', 'privacy_accepted_at', 'account_state'];

    protected $attributes = ['account_state' => 'active', 'locale' => 'en'];

    protected $hidden = ['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'telegram_link_token'];

    protected function casts(): array
    {
        return [
            'dashboard_prefs' => 'array',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'mfa_secret' => 'encrypted',
            'mfa_recovery_codes' => 'encrypted:array',
            'mfa_enabled_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'notification_prefs' => 'array',
            'telegram_linked_at' => 'datetime',
            'telegram_link_expires_at' => 'datetime',
        ];
    }

    public static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = self::normalizeEmail($value);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles')->withPivot('assigned_by', 'created_at');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(MemberProfile::class);
    }

    public function membership(): HasOne
    {
        return $this->hasOne(Membership::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    /** Notification topics => channels. Defaults: everything in-app and email; Telegram once linked. */
    public const NOTIFY_TOPICS = [
        'account' => ['Membership, payments and renewals', 'Application decisions, invoices, receipts and renewal reminders', 'id-card'],
        'news' => ['News & announcements', 'New society news and announcements', 'newspaper'],
        'events' => ['Events', 'New conferences, workshops and webinars', 'calendar-days'],
        'knowledge' => ['Knowledge hub', 'New guidelines, resources and members\' publications, and reviews of your submissions', 'book-open'],
    ];

    public const NOTIFY_CHANNELS = ['in_app' => 'In the portal', 'email' => 'Email', 'telegram' => 'Telegram'];

    public function wantsNotification(string $topic, string $channel): bool
    {
        $prefs = $this->notification_prefs ?? [];
        if ($channel === 'telegram' && ! $this->telegram_chat_id) {
            return false;
        }
        $default = $channel !== 'email' || $topic === 'account';

        return (bool) ($prefs[$topic][$channel] ?? $default);
    }

    /** Reserved test domains (demo accounts) never receive bulk mail. */
    public function hasDeliverableEmail(): bool
    {
        return ! preg_match('/\.(test|example|invalid|localhost)$/i', (string) $this->email) && ! str_ends_with(strtolower((string) $this->email), '@example.com');
    }

    public function hasRole(string ...$slugs): bool
    {
        return $this->roleSlugs()->intersect($slugs)->isNotEmpty();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(Role::SUPER_ADMIN);
    }

    /** True when any of the user's roles grants the permission (super admin: always). */
    public function hasPermission(string $permission): bool
    {
        return $this->roles->contains(fn (Role $r) => $r->grants($permission));
    }

    /** @return list<string> */
    public function permissions(): array
    {
        return $this->roles->flatMap(fn (Role $r) => $r->effectivePermissions())->unique()->values()->all();
    }

    public function roleSlugs()
    {
        return $this->roles->pluck('slug');
    }

    public function isStaff(): bool
    {
        return $this->roles->isNotEmpty();
    }

    public function requiresMfa(): bool
    {
        // Two-factor sign-in can be switched off site-wide (MFA_REQUIRED=false in .env).
        return (bool) config('society.mfa_required') && $this->roles->contains(fn ($r) => $r->requires_mfa);
    }

    public function hasMfa(): bool
    {
        return $this->mfa_enabled_at !== null && $this->mfa_secret !== null;
    }

    public function isActive(): bool
    {
        return $this->account_state === 'active';
    }
}
