<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Services\InvoiceService;
use Tests\TestCase;

class RolesAndDemoTest extends TestCase
{
    public function test_super_admin_has_every_permission(): void
    {
        $super = $this->staff('super_admin');
        foreach (Role::allPermissions() as $p) {
            $this->assertTrue($super->can($p), $p);
        }
        $this->actingAsStaff($super)->get(route('admin.finance.dashboard'))->assertOk();
        $this->get(route('admin.roles.index'))->assertOk()->assertSee('Super administrator');
    }

    public function test_super_admin_creates_a_role_and_its_permissions_take_effect(): void
    {
        $this->actingAsStaff($this->staff('super_admin'))
            ->post(route('admin.roles.store'), ['name' => 'Events coordinator', 'description' => 'Runs events', 'permissions' => ['admin.access', 'content.edit']])
            ->assertRedirect(route('admin.roles.index'));
        $role = Role::where('slug', 'events_coordinator')->firstOrFail();
        $this->assertSame(['admin.access', 'content.edit'], $role->permissions);
        $this->assertFalse($role->is_system);
        $this->assertTrue(AuditLog::where('action', 'role.created')->exists());

        $person = $this->staff('events_coordinator');
        $this->assertTrue($person->can('content.edit'));
        $this->assertFalse($person->can('content.publish'));
        $this->actingAsStaff($person)->get(route('admin.content.index', 'events'))->assertOk();
        $this->get(route('admin.finance.dashboard'))->assertForbidden();
    }

    public function test_editing_built_in_role_permissions_changes_access(): void
    {
        $publisherRole = Role::where('slug', 'publisher')->first();
        $publisher = $this->staff('publisher');
        $this->assertFalse($publisher->can('messages.view'));

        $this->actingAsStaff($this->staff('super_admin'))
            ->put(route('admin.roles.update', $publisherRole), ['name' => $publisherRole->name, 'permissions' => [...$publisherRole->permissions, 'messages.view']])
            ->assertRedirect();
        $this->assertTrue($publisher->fresh()->can('messages.view'));
    }

    public function test_built_in_and_super_admin_roles_are_protected(): void
    {
        $this->actingAsStaff($this->staff('super_admin'));
        $this->delete(route('admin.roles.destroy', Role::where('slug', 'publisher')->first()))->assertSessionHasErrors('role');
        $this->get(route('admin.roles.edit', Role::where('slug', 'super_admin')->first()))->assertForbidden();
        $this->assertDatabaseHas('roles', ['slug' => 'publisher']);
    }

    public function test_non_super_admin_cannot_grant_permissions_they_lack_or_hand_out_super_admin(): void
    {
        $admin = $this->staff('society_admin');
        $this->actingAsStaff($admin)->post(route('admin.roles.store'), ['name' => 'Sneaky', 'permissions' => ['admin.access', 'finance.approve']]);
        $this->assertSame(['admin.access'], Role::where('slug', 'sneaky')->first()->permissions);

        $target = User::factory()->create();
        $this->put(route('admin.users.roles', $target), ['roles' => [Role::where('slug', 'super_admin')->value('id')], 'account_state' => 'active'])->assertSessionHasErrors('roles');
        $this->put(route('admin.users.roles', $admin), ['roles' => Role::whereIn('slug', ['society_admin', 'finance_approver'])->pluck('id')->all(), 'account_state' => 'active'])->assertSessionHasErrors('roles');
        $this->assertFalse($admin->fresh()->hasRole('finance_approver'));
    }

    public function test_officer_changes_membership_level_and_next_renewal_uses_new_fee(): void
    {
        $from = $this->category(150000);
        $to = $this->category(25000, [], ['name' => 'Trainee']);
        $member = $this->memberWithProfile();
        $membership = \App\Models\Membership::create(['user_id' => $member->id, 'membership_category_id' => $from->id, 'status' => 'active', 'starts_on' => now()->subMonths(11), 'ends_on' => now()->addMonth()]);

        $this->actingAsStaff($this->staff('membership_officer'))
            ->post(route('admin.members.level', $member), ['membership_category_id' => $to->id, 'level_reason' => 'Now a fellow'])
            ->assertSessionHas('success');
        $this->assertSame($to->id, $membership->fresh()->membership_category_id);
        $this->assertTrue(AuditLog::where('action', 'membership.level_changed')->exists());

        $this->actingAsStaff($this->staff('content_editor'))
            ->post(route('admin.members.level', $member), ['membership_category_id' => $from->id, 'level_reason' => 'x'])->assertForbidden();
    }

    public function test_demo_install_creates_role_accounts_and_remove_closes_them(): void
    {
        $this->artisan('society:demo', ['action' => 'install'])->assertSuccessful();
        $admin = User::where('email', 'admin@example.test')->first();
        $this->assertTrue($admin->hasRole('society_admin'));
        $this->assertTrue($admin->hasMfa());
        $this->assertSame(18, User::where('email', 'like', 'member%@example.test')->count());

        $this->artisan('society:demo', ['action' => 'remove'])->assertSuccessful();
        $this->assertSame('closed', $admin->fresh()->account_state);
        $this->assertSame(0, \App\Models\Post::where('title', 'like', 'Sample %')->where('status', 'published')->count());
    }

    public function test_organization_applicants_must_give_organization_details(): void
    {
        $org = $this->category(1000000, [], ['name' => 'Institutional', 'member_type' => 'organization', 'representatives' => 5]);
        $user = $this->memberWithProfile();
        $base = ['membership_category_id' => $org->id, 'first_name' => 'A', 'last_name' => 'B', 'consent' => '1', 'action' => 'save'];
        $this->actingAs($user)->post(route('member.application.save'), $base)->assertSessionHasErrors(['organization_name', 'organization_type']);
        $this->post(route('member.application.save'), $base + ['organization_name' => 'Tikur Anbessa Hospital', 'organization_type' => 'hospital'])->assertSessionHasNoErrors();
        $this->assertSame('Tikur Anbessa Hospital', $user->fresh()->profile->organization_name);
    }

    public function test_membership_page_groups_professionals_organizations_supporters(): void
    {
        $this->category(150000, [], ['name' => 'Full', 'member_type' => 'individual', 'voting_rights' => true]);
        $this->category(1000000, [], ['name' => 'Institutional', 'member_type' => 'organization', 'representatives' => 5]);
        $this->category(20000, [], ['name' => 'Friend', 'member_type' => 'supporter']);
        $this->get(route('membership'))->assertOk()->assertSeeInOrder(['Professionals', 'Organizations', 'Supporters'])->assertSee('5 named representatives')->assertSee('Voting');
    }

    public function test_members_only_link_shows_friendly_teaser(): void
    {
        $post = \App\Models\Post::forceCreate(['slug' => 'secret', 'locale' => 'en', 'title' => 'Members news', 'type' => 'news', 'body' => 'hidden body', 'status' => 'published', 'visibility' => 'members', 'published_at' => now()->subHour()]);
        $this->get(route('news.show', $post->slug))->assertForbidden()->assertSee('This is for members')->assertDontSee('hidden body');
    }
}
