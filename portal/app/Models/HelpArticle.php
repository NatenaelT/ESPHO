<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A page in the built-in user manual / help centre. */
class HelpArticle extends Model
{
    public const CATEGORIES = [
        'getting-started' => ['Getting started', 'rocket'],
        'membership' => ['Membership & applications', 'id-card'],
        'payments' => ['Payments & receipts', 'credit-card'],
        'account' => ['Your account & security', 'shield-check'],
        'knowledge' => ['Knowledge hub & research', 'book-open'],
        'events' => ['Events', 'calendar-days'],
        'app' => ['Using the app on your phone', 'smartphone'],
        'staff' => ['Staff & administrators', 'user-cog'],
    ];

    public const AUDIENCES = ['everyone' => 'Everyone', 'members' => 'Signed-in members', 'staff' => 'Staff only'];

    protected $fillable = ['title', 'slug', 'category', 'audience', 'summary', 'body', 'sort_order', 'is_published'];

    protected $casts = ['is_published' => 'boolean'];

    public function scopeVisibleTo(Builder $q, ?User $user): Builder
    {
        $allowed = ['everyone'];
        if ($user) {
            $allowed[] = 'members';
            if ($user->hasPermission('admin.access')) {
                $allowed[] = 'staff';
            }
        }

        return $q->where('is_published', true)->whereIn('audience', $allowed);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category][0] ?? ucfirst($this->category);
    }

    public function categoryIcon(): string
    {
        return self::CATEGORIES[$this->category][1] ?? 'circle-help';
    }
}
