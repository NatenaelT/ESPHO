<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\HelpArticle;
use App\Models\Membership;
use App\Models\MenuItem;
use App\Models\User;
use App\Models\UserSession;
use App\Support\HtmlSanitizer;
use App\Support\Navigation;
use Database\Seeders\HelpSeeder;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PortalV3Test extends TestCase
{
    private function activeMember(): User
    {
        $u = $this->memberWithProfile();
        Membership::forceCreate(['user_id' => $u->id, 'membership_category_id' => $this->category()->id, 'status' => 'active', 'starts_on' => now()->subMonth(), 'ends_on' => now()->addYear(), 'verification_token' => str()->random(40)]);
        $u->forceFill(['email_verified_at' => now()])->save();

        return $u->fresh();
    }

    private function event(array $attrs = []): Event
    {
        return Event::create($attrs + ['title' => 'Annual conference', 'slug' => 'annual-'.uniqid(), 'starts_at' => now()->addMonth(), 'status' => 'published', 'published_at' => now()->subDay(),
            'locale' => 'en', 'visibility' => 'public', 'registration_mode' => 'internal', 'capacity' => 1]);
    }

    public function test_sanitizer_keeps_formatting_and_removes_scripts(): void
    {
        $html = HtmlSanitizer::clean('<h1 onclick="x()">Title</h1><p style="color:#b91c1c;position:fixed">Red <strong>bold</strong></p><ol><li>One</li></ol><script>alert(1)</script><a href="javascript:alert(1)">bad</a><img src="/x.jpg" onerror="y()">');
        $this->assertStringContainsString('<h2>Title</h2>', $html);
        $this->assertStringContainsString('color:#b91c1c', str_replace(' ', '', $html));
        $this->assertStringNotContainsString('position', $html);
        $this->assertStringContainsString('<ol><li>One</li></ol>', $html);
        $this->assertStringNotContainsString('script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('onclick', $html);
    }

    public function test_every_admin_page_loads_for_a_super_admin(): void
    {
        $this->seed(HelpSeeder::class);
        $admin = $this->staff('super_admin');
        $member = $this->activeMember();
        $event = $this->event();
        EventRegistration::create(['event_id' => $event->id, 'name' => 'Guest', 'email' => 'g@example.test', 'status' => 'registered']);
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.test', 'subject' => 'Help', 'message' => 'Hi', 'kind' => 'support']);

        $skip = ['admin.finance.export', 'admin.registrations.export', 'admin.members.export', 'admin.audit.export'];
        $checked = 0;
        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (! $name || ! str_starts_with($name, 'admin.') || ! in_array('GET', $route->methods(), true) || $route->parameterNames() || in_array($name, $skip, true) || str_contains($name, 'export')) {
                continue;
            }
            $res = $this->actingAsStaff($admin)->get(route($name));
            $this->assertContains($res->getStatusCode(), [200, 302], "$name returned {$res->getStatusCode()}");
            $checked++;
        }
        $this->assertGreaterThan(30, $checked);

        foreach ([
            route('admin.members.show', $member), route('admin.members.edit', $member), route('admin.users.show', $member),
            route('admin.registrations.show', EventRegistration::first()), route('admin.registrations.edit', EventRegistration::first()),
            route('admin.messages.show', ContactMessage::first()), route('admin.content.show', ['events', $event->id]),
            route('admin.help.edit', HelpArticle::first()),
        ] as $url) {
            $this->actingAsStaff($admin)->get($url)->assertOk();
        }
    }

    public function test_member_pages_and_tailored_dashboard(): void
    {
        $this->seed(HelpSeeder::class);
        $member = $this->activeMember();
        foreach (['member.dashboard', 'member.events', 'member.sessions', 'member.support', 'help.index', 'help.ticket'] as $name) {
            $this->actingAs($member)->get(route($name))->assertOk();
        }
        $this->actingAs($member)->get(route('member.dashboard'))->assertSee('Your next step')->assertDontSee('Your staff work');

        $newcomer = $this->memberWithProfile();
        $newcomer->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($newcomer)->get(route('member.dashboard'))->assertSee('Become a member');
    }

    public function test_dashboard_layout_can_be_customised(): void
    {
        $member = $this->activeMember();
        $this->actingAs($member)->put(route('member.dashboard.layout'), ['scope' => 'member', 'order' => ['receipts', 'next'], 'hidden' => ['receipts']])->assertRedirect();
        $prefs = $member->fresh()->dashboard_prefs;
        $this->assertSame('receipts', $prefs['member']['order'][0]);
        $this->assertContains('receipts', $prefs['member']['hidden']);
    }

    public function test_admin_dashboard_differs_by_role(): void
    {
        $this->actingAsStaff($this->staff('finance_officer'))->get(route('admin.dashboard'))->assertOk()->assertSee('Money collected')->assertDontSee('Website content');
        $this->actingAsStaff($this->staff('content_editor'))->get(route('admin.dashboard'))->assertOk()->assertSee('Website content')->assertDontSee('Money collected');
    }

    public function test_menu_items_follow_their_audience(): void
    {
        MenuItem::create(['menu' => 'main', 'label' => 'Members lounge', 'link' => '/account', 'audience' => 'members', 'sort_order' => 1, 'is_active' => true]);
        MenuItem::create(['menu' => 'main', 'label' => 'Visitors only', 'link' => '/join', 'audience' => 'guests', 'sort_order' => 2, 'is_active' => true]);
        Navigation::forget();

        $this->get('/')->assertOk()->assertSee('Visitors only')->assertDontSee('Members lounge');
        $this->actingAs($this->activeMember())->get('/')->assertOk()->assertSee('Members lounge')->assertDontSee('Visitors only');
    }

    public function test_theme_can_be_chosen_and_previewed(): void
    {
        $admin = $this->staff('super_admin');
        $this->actingAsStaff($admin)->post(route('admin.appearance.theme'), ['theme' => 'royal'])->assertRedirect();
        $this->get('/')->assertOk()->assertSee(config('themes.themes.royal.brand.7'), false);
        $this->get('/?theme=ocean')->assertOk(); // visitors can't preview, but the page still works
    }

    public function test_guest_support_ticket_and_staff_reply(): void
    {
        $this->post(route('help.ticket.store'), ['name' => 'Dr Guest', 'email' => 'guest@example.test', 'topic' => 'membership', 'subject' => 'How to join', 'message' => 'Which type fits a GP?'])->assertRedirect();
        $ticket = ContactMessage::firstOrFail();
        $this->assertStringStartsWith('T-', $ticket->reference);
        $this->get($ticket->guestUrl())->assertOk()->assertSee('How to join');

        $staff = $this->staff('society_admin');
        $this->actingAsStaff($staff)->post(route('admin.messages.reply', $ticket), ['body' => 'Professional membership fits.'])->assertRedirect();
        $this->assertSame(1, $ticket->replies()->count());
    }

    public function test_event_registration_with_waiting_list(): void
    {
        $event = $this->event();
        $this->post(route('events.register', $event->slug), ['name' => 'First', 'email' => 'one@example.test'])->assertRedirect();
        $this->post(route('events.register', $event->slug), ['name' => 'Second', 'email' => 'two@example.test'])->assertRedirect();
        $this->assertSame(['registered', 'waitlisted'], EventRegistration::orderBy('id')->pluck('status')->all());
    }

    public function test_admin_can_end_a_members_session(): void
    {
        $member = $this->activeMember();
        $session = UserSession::create(['user_id' => $member->id, 'session_id' => 'abc', 'ip' => '196.188.1.1', 'logged_in_at' => now(), 'last_seen_at' => now()]);
        $this->actingAsStaff($this->staff('super_admin'))->delete(route('admin.security.sessions.destroy', $session))->assertRedirect();
        $this->assertNotNull($session->fresh()->ended_at);
        $this->assertSame('terminated', $session->fresh()->end_reason);
    }

    public function test_member_crud_by_staff(): void
    {
        $admin = $this->staff('super_admin');
        $member = $this->activeMember();
        $this->actingAsStaff($admin)->delete(route('admin.members.destroy', $member), ['confirm' => 'nope'])->assertSessionHasErrors();
        $this->actingAsStaff($admin)->delete(route('admin.members.destroy', $member), ['confirm' => 'DELETE'])->assertRedirect();
        $left = User::find($member->id);
        $this->assertTrue(! $left || $left->email !== $member->email, 'Account should be deleted or anonymised');
    }

    public function test_optimise_command_runs_and_reports(): void
    {
        $this->artisan('site:optimize')->assertSuccessful();
        $this->assertNotEmpty(cache('site:optimize:last')['steps']);
        $this->actingAsStaff($this->staff('system_admin'))->get(route('admin.health'))->assertOk()->assertSee('Daily optimisation');
    }
}
