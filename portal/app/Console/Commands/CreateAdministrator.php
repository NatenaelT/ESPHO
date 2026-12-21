<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Password;

/**
 * Secure one-time bootstrap of the first society administrator. No password is
 * set on the command line: a password-reset link is e-mailed, and MFA enrolment
 * is enforced at first sign-in.
 */
class CreateAdministrator extends Command
{
    protected $signature = 'society:create-admin {email} {name} {--role=society_admin} {--force : Allow even if an administrator exists}';

    protected $description = 'Bootstrap the first administrator (password set via e-mailed link, MFA required)';

    public function handle(): int
    {
        $role = Role::where('slug', $this->option('role'))->first();
        if (! $role) {
            $this->error('Unknown role. Run the RoleSeeder first: php artisan db:seed --class=RoleSeeder --force');

            return self::FAILURE;
        }
        if (! $this->option('force') && $role->users()->exists()) {
            $this->error('An account with this role already exists. Use the admin interface, or --force.');

            return self::FAILURE;
        }

        $user = User::firstOrCreate(
            ['email' => User::normalizeEmail($this->argument('email'))],
            ['name' => $this->argument('name'), 'password' => bin2hex(random_bytes(32))],
        );
        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
        $user->roles()->syncWithoutDetaching([$role->id => ['created_at' => now()]]);
        AuditLogger::record('role.bootstrap_assigned', $user, ['role' => $role->slug]);

        Password::sendResetLink(['email' => $user->email]);
        $this->info("Administrator {$user->email} created. A password-set link has been e-mailed; MFA enrolment is required at first sign-in.");

        return self::SUCCESS;
    }
}
