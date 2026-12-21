<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Membership;
use App\Models\User;
use App\Services\Analytics;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request)
    {
        $days = in_array((int) $request->query('days'), [7, 30, 90, 365], true) ? (int) $request->query('days') : 30;
        $tz = config('society.timezone');
        $from = now($tz)->subDays($days - 1)->toDateString();

        $daily = DB::table('analytics_pages')->where('day', '>=', $from)->groupBy('day')->selectRaw('day, sum(views) as views')->pluck('views', 'day');
        $visitorsDaily = DB::table('analytics_visitors')->where('day', '>=', $from)->groupBy('day')->selectRaw('day, count(*) as n')->pluck('n', 'day');
        $series = collect(range($days - 1, 0))->map(function ($ago) use ($tz, $daily, $visitorsDaily) {
            $d = now($tz)->subDays($ago)->toDateString();

            return ['day' => $d, 'views' => (int) ($daily[$d] ?? 0), 'visitors' => (int) ($visitorsDaily[$d] ?? 0)];
        });

        $sources = DB::table('analytics_sources')->where('day', '>=', $from)->groupBy('source')->selectRaw('source, sum(visits) as visits')->orderByDesc('visits')->limit(15)->get();

        return view('admin.analytics', [
            'days' => $days,
            'series' => $series,
            'totals' => [
                'views' => $series->sum('views'),
                'visitors' => $series->sum('visitors'),
                'signed_in' => DB::table('analytics_visitors')->where('day', '>=', $from)->where('signed_in', true)->count(),
                'social' => (int) $sources->whereIn('source', Analytics::SOCIAL)->sum('visits'),
            ],
            'pages' => DB::table('analytics_pages')->where('day', '>=', $from)->groupBy('path')->selectRaw('path, sum(views) as views')->orderByDesc('views')->limit(15)->get(),
            'sources' => $sources,
            'social' => Analytics::SOCIAL,
            'members' => [
                'active' => Membership::where('status', 'active')->count(),
                'new_accounts' => User::where('created_at', '>=', now()->subDays($days))->count(),
            ],
        ]);
    }
}
