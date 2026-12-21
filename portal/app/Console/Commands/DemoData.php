<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Page;
use App\Models\Post;
use App\Models\Resource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Totp;
use Database\Seeders\DemoSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Installs or switches off a clearly labelled demo: one staff account per role,
 * sample members in every membership state, sample categories and placeholder
 * content. All demo accounts use @example.test addresses and a random password.
 */
class DemoData extends Command
{
    protected $signature = 'society:demo {action : install, refresh or remove} {--confirm-production : Required on a live site}';

    protected $description = 'Install (or switch off) labelled demo accounts and sample content';

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('confirm-production')) {
            $this->error('This is a live site. Re-run with --confirm-production to install or remove the demo.');

            return self::FAILURE;
        }

        return match ($this->argument('action')) {
            'install' => $this->install(),
            'refresh' => $this->refresh(),
            'remove' => $this->remove(),
            default => $this->invalidAction(),
        };
    }

    private function invalidAction(): int
    {
        $this->error('Action must be install or remove.');

        return self::FAILURE;
    }

    private function install(): int
    {
        $password = 'Demo-'.Str::password(14, symbols: false);
        $secret = Totp::generateSecret();
        DemoSeeder::$allowProduction = true;
        DemoSeeder::$password = $password;
        DemoSeeder::$staffMfaSecret = $secret;

        // Demo addresses can't receive mail: don't try to send any while seeding.
        Notification::fake();
        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        AuditLogger::record('demo.installed');

        $this->info('Demo installed. Every demo account uses this password: '.$password);
        $this->info('Staff demo accounts share one two-factor secret: '.$secret);
        $this->line('Add it once to an authenticator app (manual entry, time-based) and use its code for every demo staff sign-in.');
        $this->line('otpauth URI: '.Totp::uri($secret, 'ESPHO demo staff', config('society.short_name', 'ESPHO')));
        $this->table(['Email', 'Role'], collect(DemoSeeder::STAFF)->map(fn ($s) => [$s[0], implode(', ', $s[2])])
            ->push(['member1..3@example.test', 'Member: application in draft'])
            ->push(['member4..6@example.test', 'Member: application waiting for review'])
            ->push(['member7..9@example.test', 'Member: approved, invoice unpaid (can pay with Chapa)'])
            ->push(['member10..15@example.test', 'Member: active'])
            ->push(['member16..18@example.test', 'Member: active, expiring soon'])->all());

        return self::SUCCESS;
    }

    /** Update sample categories and content; demo passwords and 2FA stay the same. */
    private function refresh(): int
    {
        DemoSeeder::$allowProduction = true;
        DemoSeeder::$keepCredentials = true;
        Notification::fake();
        $this->callSilently('db:seed', ['--class' => DemoSeeder::class, '--force' => true]);
        $this->info('Demo sample data refreshed. Demo passwords are unchanged.');

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $users = User::where('email', 'like', '%@example.test')->get();
        foreach ($users as $u) {
            $u->forceFill(['account_state' => 'closed', 'password' => Str::random(40), 'mfa_secret' => null, 'mfa_enabled_at' => null])->save();
        }
        $unpublished = 0;
        foreach ([Page::class, Post::class, Event::class, Resource::class] as $model) {
            $unpublished += $model::where(fn ($q) => $q->where('title', 'like', 'Sample %')->orWhere('body', 'like', '%**Placeholder.**%'))
                ->where('status', 'published')->update(['status' => 'unpublished']);
        }
        AuditLogger::record('demo.removed', null, ['accounts_closed' => $users->count(), 'content_unpublished' => $unpublished]);
        $this->info("Demo switched off: {$users->count()} demo accounts closed, {$unpublished} sample items unpublished.");

        return self::SUCCESS;
    }
}
