<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Site refresh: people (leadership, speakers), gallery, partner kinds, member knowledge-hub
 * contributions, imported social posts, notification preferences and Telegram linking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('group', 20)->index(); // executive | speaker | guest
            $table->string('name');
            $table->string('slug', 150)->index();
            $table->string('role_title')->nullable();
            $table->string('organization')->nullable();
            $table->text('bio')->nullable();
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->unique(['group', 'slug']);
        });

        Schema::create('gallery_items', function (Blueprint $table) {
            $table->id();
            $table->string('category', 20)->default('moments'); // art | inspiration | care | moments
            $table->string('title');
            $table->string('caption')->nullable();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        Schema::table('partners', function (Blueprint $table) {
            $table->string('kind', 20)->default('partner')->index(); // partner | sponsor
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->string('source', 20)->nullable(); // facebook
            $table->string('external_id', 120)->nullable()->unique();
            $table->string('external_url', 500)->nullable();
        });

        Schema::create('contributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30)->index(); // publication | research | grant | presentation | guideline | case_report | other
            $table->string('title', 300);
            $table->string('slug', 190)->unique();
            $table->string('authors', 1000)->nullable();
            $table->text('abstract')->nullable();
            $table->string('venue', 300)->nullable(); // journal, conference or funder
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('doi', 190)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('keywords', 500)->nullable();
            $table->string('grant_role', 60)->nullable();
            $table->string('grant_status', 30)->nullable(); // applied | awarded | completed
            $table->decimal('grant_amount', 14, 2)->nullable();
            $table->string('grant_currency', 3)->nullable();
            $table->string('file_key')->nullable();
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('visibility', 10)->default('public'); // public | members
            $table->string('status', 20)->default('draft')->index(); // draft | submitted | changes_requested | approved | rejected
            $table->text('review_note')->nullable();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->json('notification_prefs')->nullable();
            $table->string('telegram_chat_id', 40)->nullable()->unique();
            $table->string('telegram_username', 64)->nullable();
            $table->timestamp('telegram_linked_at')->nullable();
            $table->string('telegram_link_token', 64)->nullable()->unique();
            $table->timestamp('telegram_link_expires_at')->nullable();
        });

        // Content notifications go out once per item.
        foreach (['posts', 'events', 'resources'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->timestamp('notified_at')->nullable());
        }

        // New permission for knowledge-hub reviewers, granted to the content roles by default.
        foreach (['society_admin', 'publisher', 'content_editor'] as $slug) {
            $role = DB::table('roles')->where('slug', $slug)->first();
            if ($role) {
                $perms = json_decode($role->permissions ?? '[]', true) ?: [];
                if (! in_array('knowledge.review', $perms, true)) {
                    $perms[] = 'knowledge.review';
                    DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode(array_values($perms))]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['posts', 'events', 'resources'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('notified_at'));
        }
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['telegram_chat_id']);
            $table->dropUnique(['telegram_link_token']);
            $table->dropColumn(['notification_prefs', 'telegram_chat_id', 'telegram_username', 'telegram_linked_at', 'telegram_link_token', 'telegram_link_expires_at']);
        });
        Schema::dropIfExists('contributions');
        Schema::table('posts', function (Blueprint $table) {
            $table->dropUnique(['external_id']);
            $table->dropColumn(['source', 'external_id', 'external_url']);
        });
        Schema::table('partners', fn (Blueprint $table) => $table->dropColumn('kind'));
        Schema::dropIfExists('gallery_items');
        Schema::dropIfExists('people');
    }
};
