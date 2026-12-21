<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TemplatedNotification;

class Notifier
{
    public static function send(User $user, string $templateKey, array $vars = [], ?string $url = null, ?string $actionText = null, string $topic = 'account'): void
    {
        $vars = ['name' => $user->profile?->full_name ?: $user->name, 'society' => config('society.short_name')] + $vars;
        $user->notify(new TemplatedNotification($templateKey, $vars, $url, $actionText, $topic));
    }

    /** Notify every user holding one of the given roles (administrative exceptions). */
    public static function staff(array $roles, string $templateKey, array $vars = [], ?string $url = null): void
    {
        User::whereHas('roles', fn ($q) => $q->whereIn('slug', $roles))->get()
            ->each(fn (User $u) => self::send($u, $templateKey, $vars, $url));
    }

    /** Notify every active staff user who holds a permission. */
    public static function permitted(string $ability, string $templateKey, array $vars = [], ?string $url = null): void
    {
        User::whereHas('roles')->where('account_state', 'active')->with('roles')->get()
            ->filter(fn (User $u) => $u->hasPermission($ability))
            ->each(fn (User $u) => self::send($u, $templateKey, $vars, $url));
    }
}
