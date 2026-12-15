<?php

namespace App\Http\Controllers\Bendahara;

use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\{Competition, Payment};
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(Request $r)
    {
        $counts = [
            'pemasukan' => Payment::where('status', PaymentStatus::Lunas->value)->sum('amount'),
            'lunas' => Payment::where('status', PaymentStatus::Lunas->value)->count(),
            'menunggu' => Payment::where('status', PaymentStatus::Menunggu->value)->count(),
            'gagal' => Payment::where('status', PaymentStatus::Gagal->value)->count(),
            'kedaluwarsa' => Payment::where('status', PaymentStatus::Kedaluwarsa->value)->count(),
        ];

        $competitions = Competition::orderBy('name')->get(['id', 'name']);
        $rekapLomba = $this->rekapPerCabang();

        $filteredQuery = $this->filteredQuery($r);
        $filteredSummary = [
            'has_filter' => $r->filled('q') || $r->filled('lomba') || $r->filled('status'),
            'count' => (clone $filteredQuery)->count(),
            'lunas_total' => (clone $filteredQuery)->where('status', PaymentStatus::Lunas->value)->sum('amount'),
        ];

        $payments = $filteredQuery->latest()->paginate(15)->withQueryString();

        return view('pengelola.bendahara', compact('counts', 'payments', 'competitions', 'rekapLomba', 'filteredSummary'));
    }

    public function export(Request $r)
    {
        $format = strtolower((string) $r->query('format', 'csv'));
        if (!in_array($format, ['csv', 'xls', 'excel'], true)) {
            $format = 'csv';
        }

        $payments = $this->filteredQuery($r)->latest()->get();
        $rekapLomba = $this->rekapPerCabang();
        $timestamp = now()->format('Ymd_His');

        $this->activityLogs->record(
            'Mengekspor laporan keuangan',
            null,
            'Format: ' . strtoupper($format) . ' (' . $payments->count() . ' transaksi)',
            $r->user()->id,
            $r
        );

        if (in_array($format, ['xls', 'excel'], true)) {
            $filename = "laporan-keuangan-himasi-cup-{$timestamp}.xls";

            return response()->streamDownload(function () use ($payments, $rekapLomba) {
                $esc = fn ($val) => htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');

                echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
                echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
                echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
                echo "<Styles>\n";
                echo "  <Style ss:ID=\"Header\"><Font ss:Bold=\"1\"/><Interior ss:Color=\"#D8AE5B\" ss:Pattern=\"Solid\"/></Style>\n";
                echo "  <Style ss:ID=\"Money\"><NumberFormat ss:Format=\"#,##0\"/></Style>\n";
                echo "</Styles>\n";

                echo "<Worksheet ss:Name=\"Transaksi\"><Table>\n";
                $headers = ['No', 'Order ID', 'Kode Pendaftaran', 'Peserta', 'Tim', 'Cabang Lomba', 'Nominal (Rp)', 'Status', 'Metode', 'Tanggal Dibuat', 'Tanggal Lunas'];
                echo '<Row>';
                foreach ($headers as $h) {
                    echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc($h) . '</Data></Cell>';
                }
                echo "</Row>\n";

                foreach ($payments as $idx => $pay) {
                    $reg = $pay->registration;
                    echo '<Row>';
                    echo '<Cell><Data ss:Type="Number">' . ($idx + 1) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($pay->order_id) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($reg?->registration_code ?? '-') . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($reg?->user?->name ?? '-') . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($reg?->team_name ?? '-') . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($reg?->competition?->name ?? '-') . '</Data></Cell>';
                    echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . ((int) $pay->amount) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc(ucfirst($pay->status)) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($pay->payment_type ?? '-') . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($pay->created_at?->format('Y-m-d H:i') ?? '-') . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="String">' . $esc($pay->paid_at?->format('Y-m-d H:i') ?? '-') . '</Data></Cell>';
                    echo "</Row>\n";
                }
                echo "</Table></Worksheet>\n";

                echo "<Worksheet ss:Name=\"Rekap per Cabang\"><Table>\n";
                $rekapHeaders = ['Cabang Lomba', 'Lunas', 'Menunggu', 'Gagal', 'Kedaluwarsa', 'Total Pemasukan (Rp)'];
                echo '<Row>';
                foreach ($rekapHeaders as $h) {
                    echo '<Cell ss:StyleID="Header"><Data ss:Type="String">' . $esc($h) . '</Data></Cell>';
                }
                echo "</Row>\n";

                foreach ($rekapLomba as $row) {
                    echo '<Row>';
                    echo '<Cell><Data ss:Type="String">' . $esc($row->name) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="Number">' . ((int) $row->lunas_count) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="Number">' . ((int) $row->menunggu_count) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="Number">' . ((int) $row->gagal_count) . '</Data></Cell>';
                    echo '<Cell><Data ss:Type="Number">' . ((int) $row->kedaluwarsa_count) . '</Data></Cell>';
                    echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">' . ((int) $row->total_pemasukan) . '</Data></Cell>';
                    echo "</Row>\n";
                }
                echo "</Table></Worksheet>\n";
                echo "</Workbook>\n";
            }, $filename, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Cache-Control' => 'no-store, no-cache',
            ]);
        }

        $filename = "laporan-keuangan-himasi-cup-{$timestamp}.csv";

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $safeCell = static function ($value): string {
                $str = (string) ($value ?? '');
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@'], true)) {
                    return "'" . $str;
                }
                return $str;
            };

            fputcsv($out, [
                'No',
                'Order ID',
                'Kode Pendaftaran',
                'Peserta',
                'Tim',
                'Cabang Lomba',
                'Nominal',
                'Status',
                'Metode',
                'Tanggal Dibuat',
                'Tanggal Lunas',
            ]);

            foreach ($payments as $idx => $pay) {
                $reg = $pay->registration;
                fputcsv($out, [
                    $idx + 1,
                    $safeCell($pay->order_id),
                    $safeCell($reg?->registration_code ?? '-'),
                    $safeCell($reg?->user?->name ?? '-'),
                    $safeCell($reg?->team_name ?? '-'),
                    $safeCell($reg?->competition?->name ?? '-'),
                    (int) $pay->amount,
                    ucfirst($pay->status),
                    $safeCell($pay->payment_type ?? '-'),
                    $pay->created_at?->format('Y-m-d H:i') ?? '-',
                    $pay->paid_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    private function filteredQuery(Request $r)
    {
        $query = Payment::with(['registration.competition', 'registration.user']);

        if ($r->filled('q')) {
            $term = trim((string) $r->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('order_id', 'like', '%' . $term . '%')
                    ->orWhereHas('registration', function ($regQ) use ($term) {
                        $regQ->where('registration_code', 'like', '%' . $term . '%')
                            ->orWhere('team_name', 'like', '%' . $term . '%')
                            ->orWhereHas('user', fn ($uQ) => $uQ->where('name', 'like', '%' . $term . '%'));
                    });
            });
        }

        if ($r->filled('lomba')) {
            $compId = (int) $r->query('lomba');
            $query->whereHas('registration', fn ($regQ) => $regQ->where('competition_id', $compId));
        }

        $status = (string) $r->query('status', '');
        if (in_array($status, PaymentStatus::values(), true)) {
            $query->where('status', $status);
        }

        return $query;
    }

    private function rekapPerCabang()
    {
        $stats = DB::table('payments')
            ->join('registrations', 'registrations.id', '=', 'payments.registration_id')
            ->selectRaw("
                registrations.competition_id,
                SUM(CASE WHEN payments.status = 'lunas' THEN 1 ELSE 0 END) as lunas_count,
                SUM(CASE WHEN payments.status = 'menunggu' THEN 1 ELSE 0 END) as menunggu_count,
                SUM(CASE WHEN payments.status = 'gagal' THEN 1 ELSE 0 END) as gagal_count,
                SUM(CASE WHEN payments.status = 'kedaluwarsa' THEN 1 ELSE 0 END) as kedaluwarsa_count,
                SUM(CASE WHEN payments.status = 'lunas' THEN payments.amount ELSE 0 END) as total_pemasukan
            ")
            ->groupBy('registrations.competition_id')
            ->get()
            ->keyBy('competition_id');

        return Competition::orderBy('name')->get(['id', 'name', 'fee'])->map(function ($comp) use ($stats) {
            $row = $stats->get($comp->id);

            return (object) [
                'id' => $comp->id,
                'name' => $comp->name,
                'fee' => $comp->fee,
                'lunas_count' => (int) ($row->lunas_count ?? 0),
                'menunggu_count' => (int) ($row->menunggu_count ?? 0),
                'gagal_count' => (int) ($row->gagal_count ?? 0),
                'kedaluwarsa_count' => (int) ($row->kedaluwarsa_count ?? 0),
                'total_pemasukan' => (int) ($row->total_pemasukan ?? 0),
            ];
        });
    }
}
