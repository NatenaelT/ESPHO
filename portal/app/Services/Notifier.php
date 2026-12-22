<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\TemplatedNotification;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    public static function send(User $user, string $templateKey, array $vars = [], ?string $url = null, ?string $actionText = null, string $topic = 'account'): void
    {
        $vars = ['name' => $user->profile?->full_name ?: $user->name, 'society' => config('society.short_name')] + $vars;
        $user->notify(new TemplatedNotification($templateKey, $vars, $url, $actionText, $topic));
    }

    /** Email someone without an account (guest support tickets, event registrations). */
    public static function guest(string $email, string $name, string $templateKey, array $vars = [], ?string $url = null, ?string $actionText = null): void
    {
        $vars = ['name' => $name, 'society' => config('society.short_name')] + $vars;
        Notification::route('mail', [$email => $name])->notify(new TemplatedNotification($templateKey, $vars, $url, $actionText, 'account', true));
    }

    /** Send to the account if there is one, otherwise by email only. */
    public static function person(?User $user, string $email, string $name, string $templateKey, array $vars = [], ?string $url = null, ?string $actionText = null): void
    {
        $user ? self::send($user, $templateKey, $vars, $url, $actionText) : self::guest($email, $name, $templateKey, $vars, $url, $actionText);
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
