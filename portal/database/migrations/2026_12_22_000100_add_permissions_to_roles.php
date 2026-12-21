<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Roles become editable: each role stores its own permission list, and built-in
 * roles are flagged so they cannot be deleted. Existing roles receive the
 * default permissions from config/society.php, and the super administrator role
 * is added.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->json('permissions')->nullable()->after('description');
            $table->boolean('is_system')->default(false)->after('requires_mfa');
        });

        $defaults = [];
        foreach (config('society.abilities') as $ability => $roles) {
            foreach ($roles as $slug) {
                $defaults[$slug][] = $ability;
            }
        }
        foreach (DB::table('roles')->get() as $role) {
            DB::table('roles')->where('id', $role->id)->update([
                'permissions' => json_encode(array_values($defaults[$role->slug] ?? [])),
                'is_system' => array_key_exists($role->slug, config('society.roles')),
            ]);
        }
        if (! DB::table('roles')->where('slug', 'super_admin')->exists()) {
            DB::table('roles')->insert([
                'slug' => 'super_admin', 'name' => 'Super administrator',
                'description' => 'Full access to every part of the system, including roles and permissions.',
                'permissions' => json_encode([]), 'requires_mfa' => true, 'is_system' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('roles')->where('slug', 'super_admin')->delete();
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn(['permissions', 'is_system']);
        });
    }
};
