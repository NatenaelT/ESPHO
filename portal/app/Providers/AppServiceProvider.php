<?php

namespace App\Providers;

use App\Models\User;
use App\Payments\ChapaV2Gateway;
use App\Payments\FakeGateway;
use App\Payments\PaymentGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Events\NotificationFailed;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(PaymentGateway::class, function () {
            $config = config('payments.chapa');

            return match (config('payments.driver')) {
                'chapa_v2' => new ChapaV2Gateway($config),
                'chapa_v1' => new \App\Payments\ChapaV1Gateway($config),
                'fake' => new FakeGateway($config),
                default => throw new InvalidArgumentException('Unsupported payment driver.'),
            };
        });
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers()->uncompromised(3));
        if ($this->app->environment('local', 'testing')) {
            Password::defaults(fn () => Password::min(10)->letters()->numbers());
        }

        // Permission checks for every protected action. Each role stores its own
        // permission list (editable on the Roles screen); super admins have all.
        foreach (\App\Models\Role::allPermissions() as $ability) {
            Gate::define($ability, fn (User $user) => $user->isActive() && $user->hasPermission($ability));
        }

        RateLimiter::for('login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
        RateLimiter::for('forms', fn (Request $r) => Limit::perMinute(5)->by($r->ip()));
        RateLimiter::for('webhooks', fn (Request $r) => Limit::perMinute(120)->by($r->ip()));
        RateLimiter::for('mfa', fn (Request $r) => Limit::perMinute(6)->by(($r->user()?->id ?? 'guest').'|'.$r->ip()));

        // Delivery status for e-mail / in-app notifications.
        Event::listen(NotificationSent::class, function (NotificationSent $e) {
            if (property_exists($e->notification, 'templateKey')) {
                \App\Models\NotificationDelivery::create(['user_id' => $e->notifiable->id ?? null, 'template_key' => $e->notification->templateKey, 'channel' => $e->channel, 'state' => 'sent']);
            }
        });
        Event::listen(NotificationFailed::class, function (NotificationFailed $e) {
            if (property_exists($e->notification, 'templateKey')) {
                \App\Models\NotificationDelivery::create(['user_id' => $e->notifiable->id ?? null, 'template_key' => $e->notification->templateKey, 'channel' => $e->channel, 'state' => 'failed', 'error' => substr(json_encode($e->data), 0, 500)]);
            }
        });
    }
}
