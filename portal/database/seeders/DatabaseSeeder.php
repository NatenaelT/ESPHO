<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Production: `php artisan db:seed --force` seeds roles and templates only.
     * Local/staging demo data: `php artisan db:seed --class=DemoSeeder`.
     */
    public function run(): void
    {
        $this->call([RoleSeeder::class, TemplateSeeder::class, HelpSeeder::class]);
    }
}
