<?php

namespace App\Console\Commands;

use App\Payments\PaymentService;
use Illuminate\Console\Command;

class ReconcilePayments extends Command
{
    protected $signature = 'payments:reconcile {--limit=50}';

    protected $description = 'Re-verify unresolved payment attempts with bounded backoff';

    public function handle(PaymentService $payments): int
    {
        $n = $payments->reconcile((int) $this->option('limit'));
        $this->info("Checked {$n} attempt(s).");

        return self::SUCCESS;
    }
}
