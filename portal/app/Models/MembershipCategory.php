<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class MembershipCategory extends Model
{
    use HasFactory;

    protected $fillable = ['slug', 'member_type', 'name', 'description', 'eligibility', 'benefits', 'requires_documents', 'voting_rights', 'verification_note', 'representatives', 'is_active', 'sort_order'];

    public function isOrganization(): bool
    {
        return $this->member_type === 'organization';
    }

    protected $casts = ['voting_rights' => 'boolean', 'representatives' => 'integer', 'requires_documents' => 'boolean', 'is_active' => 'boolean'];

    public function feeVersions(): HasMany
    {
        return $this->hasMany(FeeVersion::class);
    }

    /** The fee version in effect on the given date (defaults to today in society timezone). */
    public function effectiveFee(?Carbon $on = null): ?FeeVersion
    {
        $date = ($on ?? now(config('society.timezone')))->toDateString();

        return $this->feeVersions()
            ->whereDate('effective_from', '<=', $date)
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhereDate('effective_to', '>=', $date))
            ->orderByDesc('effective_from')
            ->first();
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }
}
