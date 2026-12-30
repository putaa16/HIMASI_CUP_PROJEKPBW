<?php

namespace App\Http\Controllers\Bendahara;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Services\ActivityLogService;
use App\Services\FinanceReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller dashboard monitoring keuangan dan ekspor laporan (CSV/Excel) untuk Bendahara.
 */
class FinanceController extends Controller
{
    public function __construct(
        private readonly FinanceReportService $financeReports,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function index(Request $request): View
    {
        $counts = $this->financeReports->summaryCounts();
        $competitions = Competition::orderBy('name')->get(['id', 'name']);
        $rekapLomba = $this->financeReports->recapPerCompetition();

        $filteredQuery = $this->financeReports->filteredPaymentsQuery($request);
        $filteredSummary = [
            'has_filter' => $request->filled('q') || $request->filled('lomba') || $request->filled('status'),
            'count' => (clone $filteredQuery)->count(),
            'lunas_total' => (clone $filteredQuery)->where('status', PaymentStatus::Lunas->value)->sum('amount'),
        ];

        $payments = $filteredQuery->latest()->paginate(15)->withQueryString()->fragment('daftar-transaksi');

        return view('bendahara.index', compact(
            'counts',
            'payments',
            'competitions',
            'rekapLomba',
            'filteredSummary'
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        $format = strtolower((string) $request->query('format', 'csv'));
        if (! in_array($format, ['csv', 'xls', 'excel'], true)) {
            $format = 'csv';
        }

        $payments = $this->financeReports->filteredPaymentsQuery($request)->latest()->get();
        $rekapLomba = $this->financeReports->recapPerCompetition();
        $timestamp = now()->format('Ymd_His');

        $this->activityLogs->record(
            'Mengekspor laporan keuangan',
            null,
            'Format: '.strtoupper($format).' ('.$payments->count().' transaksi)',
            $request->user()->id,
            $request
        );

        if (in_array($format, ['xls', 'excel'], true)) {
            return $this->financeReports->streamExcelDownload($payments, $rekapLomba, $timestamp);
        }

        return $this->financeReports->streamCsvDownload($payments, $timestamp);
    }
}
