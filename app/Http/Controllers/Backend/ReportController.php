<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Payment reports. Filters use the real created_at timestamp (the old
 * order_date / order_month / order_year text columns are kept only for display).
 * Totals are shown per currency and converted to USD.
 */
class ReportController extends Controller
{
    private const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July',
        'August', 'September', 'October', 'November', 'December'];

    /** Years that have payments, newest first, always including the current year. */
    private function years(): array
    {
        $oldest = Payment::min('created_at');
        $first = $oldest ? Carbon::parse($oldest)->year : now()->year;

        return range(now()->year, min($first, now()->year));
    }

    private function totals($payments): array
    {
        return [
            'by_currency' => $payments->groupBy(fn ($p) => $p->currency ?? 'USD')
                ->map(fn ($group, $currency) => Money::format($group->sum('total_amount'), $currency)),
            'usd' => Money::format($payments->sum(fn ($p) => $p->totalInUsd()), 'USD'),
        ];
    }

    public function ReportView()
    {
        $years = $this->years();
        $months = self::MONTHS;

        return view('admin.backend.report.report_view', compact('years', 'months'));
    }

    public function SearchByDate(Request $request)
    {
        $request->validate(['date' => ['required', 'date']]);

        $date = Carbon::parse($request->date);
        $formatDate = $date->format('d F Y');

        $payment = Payment::whereDate('created_at', $date->toDateString())->latest()->get();
        $totals = $this->totals($payment);

        return view('admin.backend.report.report_by_date', compact('payment', 'formatDate', 'totals'));
    }

    public function SearchByMonth(Request $request)
    {
        $request->validate([
            'month' => ['required', 'in:'.implode(',', self::MONTHS)],
            'year_name' => ['required', 'integer', 'between:2000,2100'],
        ]);

        $month = $request->month;
        $year = (int) $request->year_name;
        $monthNumber = array_search($month, self::MONTHS, true) + 1;

        $payment = Payment::whereYear('created_at', $year)->whereMonth('created_at', $monthNumber)->latest()->get();
        $totals = $this->totals($payment);

        return view('admin.backend.report.report_by_month', compact('payment', 'month', 'year', 'totals'));
    }

    public function SearchByYear(Request $request)
    {
        $request->validate(['year' => ['required', 'integer', 'between:2000,2100']]);

        $year = (int) $request->year;

        $payment = Payment::whereYear('created_at', $year)->latest()->get();
        $totals = $this->totals($payment);

        return view('admin.backend.report.report_by_year', compact('payment', 'year', 'totals'));
    }
}
