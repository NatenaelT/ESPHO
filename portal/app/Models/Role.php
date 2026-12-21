<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    public const SUPER_ADMIN = 'super_admin';

    protected $fillable = ['slug', 'name', 'description', 'permissions', 'requires_mfa'];

    protected $casts = ['requires_mfa' => 'boolean', 'is_system' => 'boolean', 'permissions' => 'array'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_roles');
    }

    public function isSuperAdmin(): bool
    {
        return $this->slug === self::SUPER_ADMIN;
    }

    /** @return list<string> */
    public function effectivePermissions(): array
    {
        return $this->isSuperAdmin() ? self::allPermissions() : array_values(array_intersect($this->permissions ?? [], self::allPermissions()));
    }

    public function grants(string $permission): bool
    {
        return $this->isSuperAdmin() || in_array($permission, $this->permissions ?? [], true);
    }

    /** Every permission key in the catalogue. @return list<string> */
    public static function allPermissions(): array
    {
        return array_merge(...array_map('array_keys', array_values(config('society.permissions'))));
    }

    /** Default permissions for a built-in role. @return list<string> */
    public static function defaultPermissionsFor(string $slug): array
    {
        return array_keys(array_filter(config('society.abilities'), fn ($roles) => in_array($slug, $roles, true)));
    }
}
