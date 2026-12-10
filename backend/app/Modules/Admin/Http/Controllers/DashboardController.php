<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Services\ReportRange;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Orders\Contracts\SalesAnalytics;
use App\Modules\Shared\Admin\WorkQueues;
use App\Modules\Shared\Support\MoneyPresenter as M;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Work queues for every admin; sales KPIs for those who may see reports (ADMIN_DASHBOARD.md §2). */
final class DashboardController
{
    public function __invoke(Request $request, WorkQueues $queues, SalesAnalytics $sales, UserDirectory $users): JsonResponse
    {
        $user = $request->user();
        $can = fn (string $p): bool => $user->checkPermissionTo($p);

        $kpis = null;
        if ($can('reports.view')) {
            $today = ReportRange::lastDays(1);
            $week = ReportRange::lastDays(7);
            $series = ReportRange::lastDays(14);
            $t = $sales->sales($today->from, $today->to, $today->timezone, 0);
            $w = $sales->sales($week->from, $week->to, $week->timezone, 0);
            $s = $sales->sales($series->from, $series->to, $series->timezone, 0);
            $c = $s['currency'];
            $kpi = fn (array $r, $range) => [
                'store_orders' => $r['totals']['store_orders'],
                'goods' => M::present($r['totals']['goods'], $c),
                'new_customers' => $users->countCustomersCreated($range->from, $range->to),
            ];
            $kpis = [
                'today' => $kpi($t, $today),
                'last_7_days' => $kpi($w, $week),
                'by_day' => array_map(fn ($d) => [
                    'date' => $d['date'], 'store_orders' => $d['store_orders'], 'goods' => M::present($d['goods'], $c),
                ], $s['by_day']),
            ];
        }

        return response()->json(['data' => [
            'queues' => array_map(fn ($q) => ['key' => $q['key'], 'count' => $q['count']], $queues->countsFor($can)),
            'kpis' => $kpis,
            'timezone' => ReportRange::timezone(),
        ]]);
    }
}
