<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membership is different for professionals, organizations and supporters:
 * each category now has a member type, voting rights, a verification note and
 * (for organizations) the number of named representatives. Organization
 * applicants record their organization's details on their profile.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('membership_categories', function (Blueprint $table) {
            $table->string('member_type', 20)->default('individual')->after('slug'); // individual | organization | supporter
            $table->boolean('voting_rights')->default(false)->after('requires_documents');
            $table->string('verification_note', 300)->nullable()->after('voting_rights');
            $table->unsignedSmallInteger('representatives')->nullable()->after('verification_note');
        });
        Schema::table('member_profiles', function (Blueprint $table) {
            $table->string('organization_name', 190)->nullable();
            $table->string('organization_type', 40)->nullable();
            $table->string('organization_registration_no', 80)->nullable();
            $table->string('organization_website', 190)->nullable();
            $table->string('contact_role', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('membership_categories', fn (Blueprint $t) => $t->dropColumn(['member_type', 'voting_rights', 'verification_note', 'representatives']));
        Schema::table('member_profiles', fn (Blueprint $t) => $t->dropColumn(['organization_name', 'organization_type', 'organization_registration_no', 'organization_website', 'contact_role']));
    }
};
