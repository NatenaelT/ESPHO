<?php

namespace Tests\Feature;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Membership;
use App\Models\Partner;
use App\Models\Person;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\SiteContentSeeder;
use Database\Seeders\TemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteRefreshTest extends TestCase
{
    private function activeMember(): User
    {
        $u = $this->memberWithProfile();
        Membership::forceCreate(['user_id' => $u->id, 'membership_category_id' => $this->category()->id, 'status' => 'active', 'starts_on' => now()->subMonth(), 'ends_on' => now()->addYear(), 'verification_token' => str()->random(40)]);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u->fresh();
    }

    public function test_real_site_content_is_imported_and_shown(): void
    {
        Storage::fake('public');
        Storage::fake('private');
        $this->seed(SiteContentSeeder::class);
        $this->seed(SiteContentSeeder::class); // re-running must not duplicate

        $this->assertSame(8, Person::where('group', 'executive')->count());
        $this->assertGreaterThan(20, Person::where('group', 'speaker')->count());
        $this->assertSame(15, Partner::where('kind', 'partner')->count());
        $this->assertTrue(Event::where('slug', 'espho-inauguration-2026')->exists());

        $this->get('/')->assertOk()->assertSee('Redefining Pediatric Cancer Care')->assertSee('Dr. Abel Hailu')->assertSee('info@espho.org');
        $this->get(route('leadership'))->assertOk()->assertSee('Mrs. Meaza Gashaw')->assertSee('Finance Lead');
        $this->get(route('events.show', 'espho-inauguration-2026'))->assertOk()->assertSee('Prof. Jennifer Geel')->assertSee('Guest of honour');
        $this->get(route('gallery'))->assertOk()->assertSee('Brushes of hope');
        $this->get(route('page', 'objectives'))->assertOk()->assertSee('Capacity building');
    }

    public function test_navigation_has_icons_and_submenus(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Member research &amp; publications', $html);
        $this->assertStringContainsString('Vision &amp; mission', $html);
        $this->assertGreaterThan(30, substr_count($html, '<svg'));
    }

    public function test_pwa_files_are_served(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertNotNull(json_decode(file_get_contents(public_path('manifest.webmanifest')), true)['icons'] ?? null);
        $this->get('/')->assertSee('rel="manifest"', false);
        $this->get(route('offline'))->assertOk()->assertSee('No connection right now');
    }

    public function test_member_submits_research_and_reviewer_publishes_it(): void
    {
        Storage::fake('private');
        Notification::fake();
        $this->seed(TemplateSeeder::class);
        $member = $this->activeMember();
        $reviewer = $this->staff('publisher');

        $this->actingAs($member)->post(route('member.contributions.store'), [
            'type' => 'publication', 'title' => 'Outcomes of childhood ALL in Addis Ababa', 'authors' => 'Kebede A, Hailu A',
            'abstract' => 'Retrospective cohort.', 'venue' => 'JCO Global Oncology', 'year' => 2025, 'doi' => '10.1200/GO.25.00001',
            'visibility' => 'public', 'no_patient_data' => '1', 'action' => 'submit',
            'file' => UploadedFile::fake()->create('paper.pdf', 200, 'application/pdf'),
        ])->assertRedirect(route('member.contributions.index'));

        $c = Contribution::firstOrFail();
        $this->assertSame('submitted', $c->status);
        $this->get(route('knowledge.index'))->assertDontSee('Outcomes of childhood ALL');
        Notification::assertSentTo($reviewer, \App\Notifications\TemplatedNotification::class);

        $this->actingAsStaff($reviewer)->post(route('admin.contributions.decide', $c), ['decision' => 'approve', 'visibility' => 'public'])->assertRedirect();
        $this->assertSame('approved', $c->fresh()->status);
        auth()->logout();
        $this->get(route('knowledge.index'))->assertOk()->assertSee('Outcomes of childhood ALL');
        $this->get(route('knowledge.show', $c->slug))->assertOk()->assertSee('https://doi.org/10.1200/GO.25.00001', false);
        $this->get(route('knowledge.download', $c->slug))->assertOk();
    }

    public function test_submission_needs_patient_data_confirmation_and_active_membership(): void
    {
        $this->actingAs($this->activeMember())->post(route('member.contributions.store'), ['type' => 'research', 'title' => 'Registry', 'authors' => 'X', 'abstract' => 'Y', 'visibility' => 'public', 'action' => 'submit'])
            ->assertSessionHasErrors('no_patient_data');
        $newcomer = $this->memberWithProfile();
        $this->actingAs($newcomer)->post(route('member.contributions.store'), ['type' => 'research', 'title' => 'Registry', 'visibility' => 'public', 'action' => 'draft'])->assertForbidden();
        $this->assertSame(0, Contribution::count());
    }

    public function test_members_only_contribution_is_hidden_from_public(): void
    {
        $m = $this->activeMember();
        $c = new Contribution(['type' => 'grant', 'title' => 'Private grant', 'visibility' => 'members']);
        $c->user_id = $m->id;
        $c->forceFill(['status' => 'approved', 'published_at' => now()])->save();
        $this->get(route('knowledge.index'))->assertDontSee('Private grant');
        $this->get(route('knowledge.show', $c->slug))->assertForbidden();
        $this->actingAs($m)->get(route('knowledge.show', $c->slug))->assertOk();
    }

    public function test_telegram_linking_through_the_bot(): void
    {
        config(['services.telegram.bot_token' => 'T', 'services.telegram.bot_username' => 'espho_bot', 'services.telegram.webhook_secret' => 'sekret']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $user = $this->activeMember();

        $res = $this->actingAs($user)->post(route('member.telegram.link'));
        $token = $user->fresh()->telegram_link_token;
        $res->assertRedirect('https://t.me/espho_bot?start='.$token);

        $update = ['message' => ['chat' => ['id' => 555, 'type' => 'private'], 'from' => ['username' => 'drabebe'], 'text' => '/start '.$token]];
        $this->postJson(route('webhooks.telegram'), $update)->assertForbidden(); // no secret header
        $this->postJson(route('webhooks.telegram'), $update, ['X-Telegram-Bot-Api-Secret-Token' => 'sekret'])->assertOk();

        $user->refresh();
        $this->assertSame('555', $user->telegram_chat_id);
        $this->assertNull($user->telegram_link_token);
        $this->assertTrue($user->wantsNotification('news', 'telegram'));

        // The same code cannot be used twice.
        $this->postJson(route('webhooks.telegram'), ['message' => ['chat' => ['id' => 777, 'type' => 'private'], 'text' => '/start '.$token]], ['X-Telegram-Bot-Api-Secret-Token' => 'sekret'])->assertOk();
        $this->assertSame(0, User::where('telegram_chat_id', '777')->count());

        $this->postJson(route('webhooks.telegram'), ['message' => ['chat' => ['id' => 555, 'type' => 'private'], 'text' => '/stop']], ['X-Telegram-Bot-Api-Secret-Token' => 'sekret'])->assertOk();
        $this->assertNull($user->fresh()->telegram_chat_id);
    }

    public function test_content_alerts_follow_each_members_choices(): void
    {
        Notification::fake();
        $a = $this->activeMember();
        $b = $this->activeMember();
        $this->actingAs($b)->put(route('member.notifications.settings.update'), ['prefs' => ['account' => ['in_app' => 1]]])->assertRedirect();
        $this->assertFalse($b->fresh()->wantsNotification('news', 'in_app'));
        $this->assertTrue($b->fresh()->wantsNotification('account', 'email'));

        Post::forceCreate(['slug' => 'n1', 'locale' => 'en', 'title' => 'Fresh news', 'type' => 'news', 'excerpt' => 'x', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subMinute()]);
        Post::forceCreate(['slug' => 'old', 'locale' => 'en', 'title' => 'Old news', 'type' => 'news', 'status' => 'published', 'visibility' => 'public', 'published_at' => now()->subDays(10)]);
        $this->artisan('notify:new-content')->assertSuccessful();
        $this->artisan('notify:new-content')->assertSuccessful();

        Notification::assertSentToTimes($a, \App\Notifications\ContentAlert::class, 1);
        $sent = Notification::sent($b, \App\Notifications\ContentAlert::class)->first();
        $this->assertSame([], $sent ? $sent->via($b->fresh()) : []);
    }

    public function test_facebook_posts_are_imported_once_with_their_photo(): void
    {
        Storage::fake('public');
        config(['services.facebook.page_id' => '123', 'services.facebook.page_token' => 'tok']);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        Http::fake([
            'graph.facebook.com/*' => Http::response(['data' => [
                ['id' => '123_1', 'message' => "World Childhood Cancer Day\nWe joined families at Tikur Anbessa.", 'created_time' => '2026-02-15T09:00:00+0000', 'permalink_url' => 'https://www.facebook.com/espho25/posts/1', 'full_picture' => 'https://scontent.example/p.png'],
                ['id' => '123_2', 'created_time' => '2026-02-10T09:00:00+0000'],
            ]]),
            'scontent.example/*' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $this->artisan('social:import-facebook')->assertSuccessful();
        $this->artisan('social:import-facebook')->assertSuccessful();

        $this->assertSame(1, Post::where('source', 'facebook')->count());
        $post = Post::where('source', 'facebook')->first();
        $this->assertSame('World Childhood Cancer Day', $post->title);
        $this->assertNotNull($post->cover_media_id);
        $this->assertNotNull($post->shared_at); // never shared back to Facebook
        $this->get(route('news.show', $post->slug))->assertOk()->assertSee('See the original post on Facebook');
    }

    public function test_admin_menus_include_new_sections(): void
    {
        $this->actingAsStaff($this->staff('publisher'))->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Member submissions')->assertSee('Leadership &amp; speakers', false)->assertSee('Gallery &amp; Facebook', false);
        $this->actingAsStaff($this->staff('publisher'))->get(route('admin.gallery.index'))->assertOk()->assertSee('Import from Facebook');
        $this->actingAsStaff($this->staff('finance_officer'))->get(route('admin.contributions.index'))->assertForbidden();
    }

    public function test_two_factor_can_be_switched_off_and_password_fields_can_be_revealed(): void
    {
        config(['society.mfa_required' => false]);
        $staff = $this->staff('society_admin');
        $staff->forceFill(['password' => 'Correct-horse-9'])->save();
        $this->post(route('login'), ['email' => $staff->email, 'password' => 'Correct-horse-9'])->assertRedirect(route('member.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();

        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('Show password');
    }
}
