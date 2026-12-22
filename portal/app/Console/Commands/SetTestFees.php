<?php

namespace App\Console\Commands;

use App\Models\FeeVersion;
use App\Models\MembershipCategory;
use Illuminate\Console\Command;

/**
 * Sets every membership level's current fee to a small test amount (5–15 ETB)
 * so the society can test the real Chapa payment flow with tiny charges.
 * Invoices already issued keep their own snapshot and are not touched.
 */
class SetTestFees extends Command
{
    protected $signature = 'fees:set-test {--low=5} {--high=15}';

    protected $description = 'Set all current membership fees to a test range (default 5–15 ETB)';

    public function handle(): int
    {
        $low = max(0, (int) $this->option('low'));
        $high = max($low, (int) $this->option('high'));
        $categories = MembershipCategory::orderBy('sort_order')->orderBy('id')->get();
        if ($categories->isEmpty()) {
            $this->warn('No membership categories found.');

            return self::SUCCESS;
        }

        $n = $categories->count();
        $rows = [];
        foreach ($categories->values() as $i => $category) {
            // Spread amounts evenly across the range so each level is a little different.
            $amount = $n > 1 ? (int) round($low + ($high - $low) * $i / ($n - 1)) : $low;
            $fee = $category->effectiveFee();
            if ($fee) {
                $fee->update(['amount_minor' => $amount * 100]);
            } else {
                FeeVersion::create([
                    'membership_category_id' => $category->id,
                    'amount_minor' => $amount * 100,
                    'currency' => 'ETB',
                    'effective_from' => now()->startOfDay()->toDateString(),
                    'billing_period' => 'rolling',
                    'period_months' => 12,
                    'grace_days' => 30,
                    'late_renewal_policy' => 'from_payment',
                    'notes' => 'Test fee',
                ]);
            }
            $rows[] = [$category->name, $amount.' ETB'];
        }

        $this->table(['Membership level', 'Test fee'], $rows);

        return self::SUCCESS;
    }
}
