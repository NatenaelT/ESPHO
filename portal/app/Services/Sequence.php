<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Gap-tolerant, collision-free document numbering (invoice, receipt, member numbers). */
class Sequence
{
    public static function next(string $name): int
    {
        return DB::transaction(function () use ($name) {
            $row = DB::table('number_sequences')->where('name', $name)->lockForUpdate()->first();
            if (! $row) {
                DB::table('number_sequences')->insert(['name' => $name, 'next_value' => 2]);

                return 1;
            }
            DB::table('number_sequences')->where('name', $name)->update(['next_value' => $row->next_value + 1]);

            return (int) $row->next_value;
        });
    }

    public static function formatted(string $prefix, string $name, int $pad = 5): string
    {
        $year = now(config('society.timezone'))->year;
        $n = self::next($name.':'.$year);

        return sprintf('%s-%d-%s', $prefix, $year, str_pad((string) $n, $pad, '0', STR_PAD_LEFT));
    }
}
