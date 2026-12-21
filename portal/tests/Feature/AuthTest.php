<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Totp;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_registration_requires_consent_and_sends_verification(): void
    {
        $this->post('/register', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'X@Example.org ', 'password' => 'abcdef12345', 'password_confirmation' => 'abcdef12345'])
            ->assertSessionHasErrors(['accept_terms', 'accept_privacy']);

        $this->post('/register', ['first_name' => 'A', 'last_name' => 'B', 'email' => 'X@Example.org', 'password' => 'abcdef12345', 'password_confirmation' => 'abcdef12345', 'accept_terms' => '1', 'accept_privacy' => '1'])
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'x@example.org')->firstOrFail(); // normalised
        $this->assertNotNull($user->terms_accepted_at);
        $this->assertNotNull($user->profile);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_unverified_users_cannot_reach_member_area(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/account')->assertRedirect(route('verification.notice'));
    }

    public function test_login_is_rate_limited(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertStatus(429);
    }

    public function test_suspended_account_cannot_sign_in(): void
    {
        $user = User::factory()->create(['account_state' => 'suspended']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_staff_must_enrol_and_pass_mfa(): void
    {
        $officer = $this->staff('membership_officer');
        $officer->forceFill(['mfa_secret' => null, 'mfa_enabled_at' => null])->save();
        $this->actingAs($officer)->get('/admin')->assertRedirect(route('mfa.setup'));

        $officer = $this->staff('membership_officer');
        $this->actingAs($officer)->get('/admin')->assertRedirect(route('mfa.challenge'));
        $this->post('/security/challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/security/challenge', ['code' => Totp::code($officer->mfa_secret)])->assertRedirect();
        $this->get('/admin')->assertOk();
    }

    public function test_mfa_enrolment_flow(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/security/two-factor')->assertOk();
        $secret = session('mfa_pending_secret');
        $this->post('/security/two-factor', ['code' => Totp::code($secret)])->assertOk()->assertSee('recovery codes');
        $this->assertTrue($user->fresh()->hasMfa());
    }

    public function test_totp_matches_rfc6238_vector(): void
    {
        // RFC 6238 SHA1 test secret "12345678901234567890" in base32; T=59 -> 94287082 (8 digits) -> 287082 (6 digits)
        $this->assertSame('287082', Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59));
    }
}
