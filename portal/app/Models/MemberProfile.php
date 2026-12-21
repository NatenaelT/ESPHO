<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'first_name', 'middle_name', 'last_name', 'phone', 'region', 'city', 'institution',
        'profession', 'specialty', 'license_number', 'directory_opt_in', 'communications_opt_in', 'consent_at',
        'organization_name', 'organization_type', 'organization_registration_no', 'organization_website', 'contact_role',
    ];

    protected $casts = [
        'directory_opt_in' => 'boolean',
        'communications_opt_in' => 'boolean',
        'consent_at' => 'datetime',
    ];

    /** Fields whose change requires officer re-verification. */
    public const SENSITIVE = ['first_name', 'last_name', 'profession', 'specialty', 'license_number'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([$this->title, $this->first_name, $this->middle_name, $this->last_name])));
    }
}
