<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

/** Production-safe: roles only. */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $descriptions = [
            'membership_officer' => 'Reviews applications and attachments, manages categories and membership status.',
            'finance_officer' => 'Views invoices and payments, reconciles settlements, reviews bank transfers, prepares refunds and waivers.',
            'finance_approver' => 'Independently approves manual payments, waivers, adjustments and refunds.',
            'content_editor' => 'Drafts and submits content for review. No financial or credential access.',
            'publisher' => 'Reviews, publishes, schedules and unpublishes content.',
            'society_admin' => 'Manages fee schedules, roles, settings, templates and reports; restricted audit access.',
            'system_admin' => 'Maintains hosting, releases and health. No ordinary access to member records or finances.',
        ];
        foreach (config('society.roles') as $slug => $name) {
            Role::updateOrCreate(['slug' => $slug], ['name' => $name, 'description' => $descriptions[$slug] ?? null, 'requires_mfa' => true]);
        }
    }
}
