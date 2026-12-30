<?php

namespace App\Http\Controllers\Ketua;

use App\Enums\FileVerificationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\ExecutionReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller rekap pelaksanaan, monitoring kuota, dan ekspor laporan (Excel/PDF) untuk Ketua Pelaksana.
 */
class RecapController extends Controller
{
    public function __construct(
        private readonly ExecutionReportService $reports,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function index(Request $request): View
    {
        $competitions = $this->reports->competitionsRecap();
        $registrations = $this->reports->filteredRegistrationsQuery($request)
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->fragment('daftar-peserta');
        $summary = $this->reports->summaryStats($competitions);

        return view('ketua.index', [
            'registrations' => $registrations,
            'competitions' => $competitions,
            'pemasukan' => $summary['pemasukan'],
            'totalRegistrations' => $summary['total_registrations'],
            'summary' => $summary,
        ]);
    }

    public function export(Request $request): StreamedResponse|View
    {
        $format = strtolower((string) $request->query('format', 'xls'));
        if (! in_array($format, ['xls', 'excel', 'pdf'], true)) {
            $format = 'xls';
        }

        $competitions = $this->reports->competitionsRecap();
        $registrations = $this->reports->filteredRegistrationsQuery($request)->latest()->get();
        $summary = $this->reports->summaryStats($competitions);

        $filterParts = [];
        if ($request->boolean('sah')) {
            $filterParts[] = 'Hanya Peserta Sah (Berkas Disetujui & Pembayaran Lunas)';
        } else {
            if ($request->filled('berkas') && ($fileEnum = FileVerificationStatus::tryFrom((string) $request->query('berkas')))) {
                $filterParts[] = 'Berkas: '.$fileEnum->label();
            }
            if ($request->filled('bayar') && ($payEnum = PaymentStatus::tryFrom((string) $request->query('bayar')))) {
                $filterParts[] = 'Pembayaran: '.$payEnum->label();
            }
        }
        if ($request->filled('lomba')) {
            $selectedComp = $competitions->firstWhere('id', (int) $request->query('lomba'));
            if ($selectedComp) {
                $filterParts[] = 'Cabang: '.$selectedComp->name;
            }
        }
        if ($request->filled('q')) {
            $filterParts[] = 'Pencarian: "'.trim((string) $request->query('q')).'"';
        }
        $filterLabel = $filterParts !== [] ? implode(' • ', $filterParts) : null;

        $normalizedFormat = $format === 'pdf' ? 'PDF' : 'XLS';
        $this->activityLogs->record(
            'Mengekspor laporan pelaksanaan',
            null,
            'Format: '.$normalizedFormat.' ('.$registrations->count().' peserta)',
            $request->user()->id,
            $request
        );

        if ($format === 'pdf') {
            $schedule = Setting::getMany(['registration_open', 'deadline', 'event_date']);

            return view('ketua.report-pdf', [
                'competitions' => $competitions,
                'registrations' => $registrations,
                'summary' => $summary,
                'schedule' => $schedule,
                'filterLabel' => $filterLabel,
                'printedAt' => now('Asia/Jakarta'),
                'printedBy' => $request->user()?->name ?? 'Ketua Pelaksana',
                'exportParams' => $request->only(['q', 'lomba', 'sah', 'berkas', 'bayar']),
            ]);
        }

        return $this->reports->streamExcelDownload(
            $registrations,
            $competitions,
            $summary,
            now('Asia/Jakarta')->format('Ymd_His'),
            $filterLabel
        );
    }
}
