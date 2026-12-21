<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Privacy-friendly site analytics (daily counts only: no cookies, no IP
 * addresses stored; visitors are counted with a salted daily hash) and a
 * marker for content already shared to social media.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analytics_pages', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('path', 191);
            $table->unsignedInteger('views')->default(0);
            $table->unique(['day', 'path']);
        });
        Schema::create('analytics_sources', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->string('source', 60);
            $table->unsignedInteger('visits')->default(0);
            $table->unique(['day', 'source']);
        });
        Schema::create('analytics_visitors', function (Blueprint $table) {
            $table->id();
            $table->date('day');
            $table->char('visitor', 64);
            $table->boolean('signed_in')->default(false);
            $table->unique(['day', 'visitor']);
        });
        foreach (['posts', 'events'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->timestamp('shared_at')->nullable());
        }

        // New permission: give it to the roles that get it by default.
        foreach (\Illuminate\Support\Facades\DB::table('roles')->whereIn('slug', ['society_admin', 'publisher', 'content_editor'])->get() as $role) {
            $perms = json_decode($role->permissions ?? '[]', true) ?: [];
            if (! in_array('analytics.view', $perms, true)) {
                $perms[] = 'analytics.view';
                \Illuminate\Support\Facades\DB::table('roles')->where('id', $role->id)->update(['permissions' => json_encode($perms)]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('analytics_pages');
        Schema::dropIfExists('analytics_sources');
        Schema::dropIfExists('analytics_visitors');
        foreach (['posts', 'events'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('shared_at'));
        }
    }
};
