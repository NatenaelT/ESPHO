<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TemplatedNotification;

class Notifier
{
    public static function send(User $user, string $templateKey, array $vars = [], ?string $url = null, ?string $actionText = null): void
    {
        $vars = ['name' => $user->profile?->full_name ?: $user->name, 'society' => config('society.short_name')] + $vars;
        $user->notify(new TemplatedNotification($templateKey, $vars, $url, $actionText));
    }

    /** Notify every user holding one of the given roles (administrative exceptions). */
    public static function staff(array $roles, string $templateKey, array $vars = [], ?string $url = null): void
    {
        User::whereHas('roles', fn ($q) => $q->whereIn('slug', $roles))->get()
            ->each(fn (User $u) => self::send($u, $templateKey, $vars, $url));
    }
}
