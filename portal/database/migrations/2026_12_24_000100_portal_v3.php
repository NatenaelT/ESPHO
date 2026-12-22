<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menus per role, event registrations, help centre and support tickets,
 * sign-in log with device/location, dashboard preferences and new permissions.
 */
return new class extends Migration
{
    private const GRANTS = [
        'site.design' => ['society_admin', 'publisher'],
        'support.manage' => ['society_admin', 'membership_officer'],
        'security.sessions' => ['society_admin', 'system_admin'],
        'events.registrations' => ['society_admin', 'publisher', 'content_editor', 'membership_officer'],
        'members.delete' => ['society_admin'],
    ];

    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('menu', 20)->default('main')->index(); // main | footer | member
            $table->foreignId('parent_id')->nullable()->constrained('menu_items')->cascadeOnDelete();
            $table->string('label', 120);
            $table->string('link', 500)->nullable(); // route:name, page:slug, smart:key, /path or https://…
            $table->string('icon', 40)->nullable();
            $table->string('hint', 190)->nullable();
            $table->string('audience', 20)->default('everyone'); // everyone | guests | members | active_members | staff | roles
            $table->json('roles')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->boolean('new_tab')->default(false);
            $table->timestamps();
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('registration_mode', 20)->default('external'); // none | external | internal
            $table->unsignedInteger('capacity')->nullable();
            $table->timestamp('registration_closes_at')->nullable();
        });

        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference', 20)->unique();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->string('organization', 190)->nullable();
            $table->string('profession', 120)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('registered')->index(); // registered | confirmed | waitlisted | attended | cancelled
            $table->timestamps();
            $table->index(['event_id', 'email']);
        });

        Schema::create('help_articles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category', 40)->default('getting-started');
            $table->string('audience', 20)->default('everyone'); // everyone | members | staff
            $table->string('summary', 300)->nullable();
            $table->longText('body')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('helpful_yes')->default(0);
            $table->unsignedInteger('helpful_no')->default(0);
            $table->timestamps();
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('reference', 20)->nullable()->unique();
            $table->string('topic', 40)->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('access_token', 64)->nullable();
            $table->timestamp('last_reply_at')->nullable();
        });

        Schema::create('ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_message_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('body');
            $table->boolean('is_staff')->default(false);
            $table->boolean('is_internal')->default(false);
            $table->timestamps();
        });

        Schema::create('user_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('session_id', 128)->nullable()->index();
            $table->string('device_hash', 64)->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('device_type', 20)->nullable();
            $table->string('browser', 60)->nullable();
            $table->string('platform', 60)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('region', 80)->nullable();
            $table->string('city', 80)->nullable();
            $table->boolean('is_new_device')->default(false);
            $table->boolean('is_new_location')->default(false);
            $table->timestamp('logged_in_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('end_reason', 20)->nullable(); // logout | terminated | expired | blocked
            $table->foreignId('ended_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'ended_at']);
        });

        Schema::create('login_failures', function (Blueprint $table) {
            $table->id();
            $table->string('email', 190)->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('dashboard_prefs')->nullable();
        });

        foreach (self::GRANTS as $perm => $slugs) {
            foreach ($slugs as $slug) {
                $role = DB::table('roles')->where('slug', $slug)->first();
                if (! $role) {
                    continue;
                }
                $perms = json_decode($role->permissions ?? '[]', true) ?: [];
                if (! in_array($perm, $perms, true)) {
                    $perms[] = $perm;
                    DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values($perms))]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('dashboard_prefs'));
        Schema::dropIfExists('login_failures');
        Schema::dropIfExists('user_sessions');
        Schema::dropIfExists('ticket_replies');
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropUnique(['reference']);
            $table->dropColumn(['reference', 'topic', 'priority', 'access_token', 'last_reply_at']);
        });
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('event_registrations');
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['registration_mode', 'capacity', 'registration_closes_at']));
        Schema::dropIfExists('menu_items');
    }
};
