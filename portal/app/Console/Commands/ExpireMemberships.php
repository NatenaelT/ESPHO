<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

class ExpireMemberships extends Command
{
    protected $signature = 'memberships:expire';

    protected $description = 'Mark memberships past their end date as expired';

    public function handle(MembershipService $service): int
    {
        $this->info('Expired: '.$service->expireLapsed());

        return self::SUCCESS;
    }
}
