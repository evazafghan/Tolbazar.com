<?php

namespace App\Modules\Admin\Http\Controllers;

use App\Modules\Admin\Services\ReportRange;
use App\Modules\Admin\Services\SalesReport;
use App\Modules\Finance\Contracts\FinanceSummary;
use App\Modules\Shared\Support\MoneyPresenter as M;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/** Sales (reports.view) and finance (finance.view) reports for a range of local days. */
final class ReportController
{
    public function sales(Request $request, SalesReport $report): JsonResponse|Response
    {
        $data = $request->validate([
            'format' => ['sometimes', Rule::in(['json', 'csv'])],
            'top' => ['sometimes', 'integer', 'between:1,50'],
        ]);
        $range = ReportRange::fromRequest($request);
        $body = $report->build($range, (int) ($data['top'] ?? 10));

        if (($data['format'] ?? 'json') === 'csv') {
            return response($report->csv($body), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="tolbazar-sales-'.$range->fromDate.'-'.$range->toDate.'.csv"',
                'Cache-Control' => 'no-store',
            ]);
        }

        return response()->json(['data' => $body]);
    }

    public function finance(Request $request, FinanceSummary $finance): JsonResponse
    {
        $range = ReportRange::fromRequest($request);
        $f = $finance->summary($range->from, $range->to);
        $c = $f['currency'];
        $money = fn (array $xs) => array_map(fn ($v) => M::present($v, $c), $xs);

        return response()->json(['data' => [
            'from' => $range->fromDate, 'to' => $range->toDate, 'timezone' => $range->timezone, 'currency' => $c,
            'period' => $money(array_diff_key($f['period'], ['entries' => 1])) + ['entries' => (object) $f['period']['entries']],
            'balances' => $money($f['balances']),
            'pending' => [
                'vendor_payouts' => M::present($f['pending']['vendor_payouts'], $c),
                'vendor_payouts_count' => $f['pending']['vendor_payouts_count'],
                'driver_payouts' => M::present($f['pending']['driver_payouts'], $c),
                'driver_payouts_count' => $f['pending']['driver_payouts_count'],
                'open_reconciliations' => $f['pending']['open_reconciliations'],
            ],
        ]]);
    }
}
