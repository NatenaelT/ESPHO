<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Route;

/** One link in a site menu. Who sees it is set by its audience (and roles). */
class MenuItem extends Model
{
    public const MENUS = [
        'main' => ['label' => 'Main menu (top of every page)', 'nested' => true],
        'footer' => ['label' => 'Footer quick links', 'nested' => false],
        'legal' => ['label' => 'Footer small print (privacy, terms…)', 'nested' => false],
        'member' => ['label' => 'Member account menu', 'nested' => false],
    ];

    public const AUDIENCES = [
        'everyone' => 'Everyone',
        'guests' => 'Visitors who are not signed in',
        'members' => 'Anyone signed in',
        'active_members' => 'Members with an active membership',
        'staff' => 'Staff (admin area users)',
        'roles' => 'Only these roles…',
    ];

    /** Links that change with the visitor (signed in or not). */
    public const SMART = [
        'join' => 'Join / my application',
        'pay' => 'Pay dues (invoices, or sign in)',
        'share' => 'Share research (or sign in)',
        'account' => 'My account (or sign in)',
        'login' => 'Sign in',
        'register' => 'Create account',
        'admin' => 'Admin area',
    ];

    protected $fillable = ['menu', 'parent_id', 'label', 'link', 'icon', 'hint', 'audience', 'roles', 'sort_order', 'is_visible', 'new_tab'];

    protected $casts = ['roles' => 'array', 'is_visible' => 'boolean', 'new_tab' => 'boolean'];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    /** Internal destinations offered in the menu editor. */
    public static function destinations(): array
    {
        $routes = [
            'route:home' => 'Home', 'route:about' => 'About', 'route:leadership' => 'Leadership', 'route:programs' => 'Programs & partners',
            'route:membership' => 'Membership categories', 'route:knowledge.index' => 'Knowledge hub', 'route:resources.index' => 'Guidelines & resources',
            'route:news.index' => 'News', 'route:events.index' => 'Events', 'route:gallery' => 'Gallery', 'route:contact' => 'Contact',
            'route:help.index' => 'Help centre', 'route:help.ticket' => 'Contact support',
            'route:member.dashboard' => 'Account: dashboard', 'route:member.application.edit' => 'Account: application', 'route:member.contributions.index' => 'Account: my research',
            'route:member.invoices.index' => 'Account: invoices & receipts', 'route:member.profile.edit' => 'Account: profile', 'route:member.directory' => 'Account: member directory',
            'route:member.events' => 'Account: my event registrations', 'route:member.notifications' => 'Account: notifications', 'route:member.support' => 'Account: support tickets',
            'route:member.sessions' => 'Account: devices & sign-ins', 'route:member.privacy' => 'Account: privacy', 'route:member.card' => 'Account: membership card',
            'route:member.certificate' => 'Account: certificate',
        ];
        $out = ['Site pages' => [], 'Smart links' => [], 'Content pages' => []];
        foreach ($routes as $k => $v) {
            if (Route::has(substr($k, 6))) {
                $out['Site pages'][$k] = $v;
            }
        }
        foreach (self::SMART as $k => $v) {
            $out['Smart links']['smart:'.$k] = $v;
        }
        foreach (Page::query()->orderBy('title')->get(['slug', 'title']) as $p) {
            $out['Content pages']['page:'.$p->slug] = $p->title;
        }

        return $out;
    }

    /** Resolve a stored link to a URL for the current visitor. */
    public static function resolve(?string $link): ?string
    {
        $link = trim((string) $link);
        if ($link === '') {
            return null;
        }
        $in = auth()->check();
        if (str_starts_with($link, 'route:')) {
            $name = substr($link, 6);

            return Route::has($name) ? route($name) : null;
        }
        if (str_starts_with($link, 'page:')) {
            return route('page', substr($link, 5));
        }
        if (str_starts_with($link, 'smart:')) {
            return match (substr($link, 6)) {
                'join' => $in ? route('member.application.edit') : route('register'),
                'pay' => $in ? route('member.invoices.index') : route('login'),
                'share' => $in ? route('member.contributions.create') : route('login'),
                'account' => $in ? route('member.dashboard') : route('login'),
                'login' => route('login'),
                'register' => route('register'),
                'admin' => route('admin.dashboard'),
                default => null,
            };
        }
        if (str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            return url($link);
        }
        if (preg_match('#^(https?://|mailto:|tel:)#i', $link)) {
            return $link;
        }

        return null;
    }

    public function visibleTo(?User $user): bool
    {
        if (! $this->is_visible) {
            return false;
        }

        return match ($this->audience) {
            'guests' => $user === null,
            'members' => $user !== null,
            'active_members' => $user !== null && $user->membership?->isActive(),
            'staff' => $user !== null && $user->hasPermission('admin.access'),
            'roles' => $user !== null && ($user->isSuperAdmin() || $user->hasRole(...($this->roles ?: ['__none__']))),
            default => true,
        };
    }
}
