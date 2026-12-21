<?php

namespace Tests;

use App\Models\Application;
use App\Models\FeeVersion;
use App\Models\MemberProfile;
use App\Models\MembershipCategory;
use App\Models\Role;
use App\Models\User;
use App\Services\Totp;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Notification;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.driver' => 'fake', 'payments.chapa.webhook_secret' => 'test-webhook-secret']);
        $this->app->forgetInstance(\App\Payments\PaymentGateway::class);
        $this->seed([RoleSeeder::class, TemplateSeeder::class]);
        Notification::fake();
    }

    protected function staff(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('slug', $roles)->pluck('id'));
        $user->forceFill(['mfa_secret' => Totp::generateSecret(), 'mfa_enabled_at' => now()])->save();

        return $user->fresh();
    }

    /** Act as a staff user who has passed the MFA challenge this session. */
    protected function actingAsStaff(User $user): static
    {
        return $this->actingAs($user)->withSession(['mfa_passed_for' => $user->id]);
    }

    protected function category(int $feeMinor = 150000, array $fee = [], array $attrs = []): MembershipCategory
    {
        $c = MembershipCategory::create($attrs + ['slug' => 'full'.uniqid(), 'name' => 'Full member', 'requires_documents' => false, 'is_active' => true]);
        FeeVersion::create($fee + [
            'membership_category_id' => $c->id, 'amount_minor' => $feeMinor, 'currency' => 'ETB',
            'effective_from' => now()->subYear()->toDateString(), 'billing_period' => 'rolling', 'period_months' => 12,
            'grace_days' => 30, 'late_renewal_policy' => 'from_payment',
        ]);

        return $c;
    }

    protected function memberWithProfile(array $profile = []): User
    {
        $user = User::factory()->create();
        MemberProfile::forceCreate($profile + [
            'user_id' => $user->id, 'first_name' => 'Abebe', 'last_name' => 'Kebede', 'phone' => '+251911000000',
            'region' => 'Addis Ababa', 'city' => 'Addis Ababa', 'institution' => 'Test Hospital', 'profession' => 'Physician',
        ]);

        return $user->fresh();
    }

    protected function submittedApplication(?User $user = null, ?MembershipCategory $category = null): Application
    {
        $user ??= $this->memberWithProfile();
        $category ??= $this->category();

        return Application::create(['user_id' => $user->id, 'membership_category_id' => $category->id, 'state' => 'submitted', 'submitted_on' => now()]);
    }
}
