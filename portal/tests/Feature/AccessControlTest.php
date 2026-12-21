<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use LogicException;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    public function test_members_cannot_access_admin(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_content_editor_cannot_access_finance_or_members(): void
    {
        $this->actingAsStaff($this->staff('content_editor'));
        $this->get('/admin')->assertOk();
        $this->get(route('admin.finance.dashboard'))->assertForbidden();
        $this->get(route('admin.finance.invoices'))->assertForbidden();
        $this->get(route('admin.members.index'))->assertForbidden();
        $this->get(route('admin.applications.index'))->assertForbidden();
        $this->get(route('admin.content.index', 'pages'))->assertOk();
    }

    public function test_system_admin_has_no_member_or_finance_access(): void
    {
        $this->actingAsStaff($this->staff('system_admin'));
        $this->get(route('admin.health'))->assertOk();
        $this->get(route('admin.members.index'))->assertForbidden();
        $this->get(route('admin.finance.dashboard'))->assertForbidden();
        $this->get(route('admin.audit'))->assertForbidden();
    }

    public function test_finance_officer_cannot_review_applications(): void
    {
        $app = $this->submittedApplication();
        $this->actingAsStaff($this->staff('finance_officer'))->post(route('admin.applications.decide', $app), ['decision' => 'approve'])->assertForbidden();
    }

    public function test_role_changes_are_audited_and_admin_cannot_remove_own_admin_role(): void
    {
        $admin = $this->staff('society_admin');
        $target = User::factory()->create();
        $roleId = \App\Models\Role::where('slug', 'publisher')->value('id');
        $this->actingAsStaff($admin)->put(route('admin.users.roles', $target), ['roles' => [$roleId], 'account_state' => 'active'])->assertSessionHas('success');
        $this->assertTrue($target->fresh()->hasRole('publisher'));
        $this->assertTrue(AuditLog::where('action', 'user.roles_changed')->exists());
        $this->put(route('admin.users.roles', $admin), ['roles' => [], 'account_state' => 'active'])->assertSessionHasErrors('roles');
    }

    public function test_audit_log_is_immutable(): void
    {
        $log = AuditLog::create(['action' => 'x']);
        $this->expectException(LogicException::class);
        $log->update(['action' => 'y']);
    }

    public function test_audit_redacts_secrets(): void
    {
        $log = \App\Services\AuditLogger::record('t', null, ['password' => 'p', 'nested' => ['private_key' => 'k'], 'ok' => 1]);
        $this->assertSame('[redacted]', $log->changes['password']);
        $this->assertSame('[redacted]', $log->changes['nested']['private_key']);
    }

    public function test_every_admin_page_renders_for_a_full_access_user(): void
    {
        $user = $this->staff('society_admin', 'membership_officer', 'finance_officer', 'content_editor', 'publisher', 'system_admin');
        $this->submittedApplication();
        $this->actingAsStaff($user);
        $routes = ['admin.dashboard', 'admin.applications.index', 'admin.members.index', 'admin.imports.index', 'admin.categories.index', 'admin.media.index', 'admin.partners.index',
            'admin.messages.index', 'admin.templates.index', 'admin.settings', 'admin.users.index', 'admin.audit', 'admin.health'];
        foreach ($routes as $r) {
            $this->get(route($r))->assertOk();
        }
        foreach (['pages', 'posts', 'events', 'resources'] as $t) {
            $this->get(route('admin.content.index', $t))->assertOk();
            $this->get(route('admin.content.create', $t))->assertOk();
        }
        $this->get(route('admin.members.export'))->assertOk();
    }

    public function test_member_area_pages_render(): void
    {
        $user = $this->memberWithProfile();
        $this->actingAs($user);
        foreach (['/account', '/account/profile', '/account/application', '/account/invoices', '/account/notifications', '/account/support', '/account/privacy', '/security/two-factor'] as $u) {
            $this->get($u)->assertOk();
        }
        $this->get('/account/directory')->assertForbidden(); // not an active member
        $this->get('/account/card')->assertNotFound();
        $this->get('/account/privacy/export')->assertOk();
    }
}
