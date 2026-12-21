<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

class SendRenewalReminders extends Command
{
    protected $signature = 'memberships:send-reminders';

    protected $description = 'Send renewal reminders and issue renewal invoices on configured days before expiry';

    public function handle(MembershipService $service): int
    {
        $this->info('Reminders sent: '.$service->sendReminders());

        return self::SUCCESS;
    }
}
