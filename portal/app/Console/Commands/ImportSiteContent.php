<?php

namespace App\Console\Commands;

use Database\Seeders\SiteContentSeeder;
use Illuminate\Console\Command;

class ImportSiteContent extends Command
{
    protected $signature = 'society:import-site';

    protected $description = 'Load the society\'s real content from the current espho.org website (safe to re-run)';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => SiteContentSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => \Database\Seeders\TemplateSeeder::class, '--force' => true]);
        $this->info('espho.org content imported.');

        return self::SUCCESS;
    }
}
