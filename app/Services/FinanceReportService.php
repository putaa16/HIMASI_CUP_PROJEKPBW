<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Models\Competition;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service laporan keuangan untuk dashboard Bendahara (ringkasan, filter, rekap per cabang, dan ekspor CSV/Excel).
 */
class FinanceReportService
{
    /**
     * Hitung ringkasan total pemasukan dan jumlah transaksi berdasarkan status pembayaran.
     *
     * @return array{pemasukan: int|float|string, lunas: int, menunggu: int, gagal: int, kedaluwarsa: int}
     */
    public function summaryCounts(): array
    {
        return [
            'pemasukan' => Payment::where('status', PaymentStatus::Lunas->value)->sum('amount'),
            'lunas' => Payment::where('status', PaymentStatus::Lunas->value)->count(),
            'menunggu' => Payment::where('status', PaymentStatus::Menunggu->value)->count(),
            'gagal' => Payment::where('status', PaymentStatus::Gagal->value)->count(),
            'kedaluwarsa' => Payment::where('status', PaymentStatus::Kedaluwarsa->value)->count(),
        ];
    }

    /**
     * Bangun query daftar transaksi pembayaran berdasarkan parameter filter (`q`, `lomba`, `status`).
     */
    public function filteredPaymentsQuery(Request $request): Builder
    {
        $query = Payment::with(['registration.competition', 'registration.user']);

        if ($request->filled('q')) {
            $term = addcslashes(trim((string) $request->query('q')), '%_\\');
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('order_id', 'like', '%'.$term.'%')
                    ->orWhereHas('registration', function (Builder $registrationQuery) use ($term): void {
                        $registrationQuery->where('registration_code', 'like', '%'.$term.'%')
                            ->orWhere('team_name', 'like', '%'.$term.'%')
                            ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$term.'%'));
                    });
            });
        }

        if ($request->filled('lomba')) {
            $competitionId = (int) $request->query('lomba');
            $query->whereHas('registration', fn (Builder $registrationQuery) => $registrationQuery->where('competition_id', $competitionId));
        }

        $status = (string) $request->query('status', '');
        if (in_array($status, PaymentStatus::values(), true)) {
            $query->where('status', $status);
        }

        return $query;
    }

    /**
     * Hitung rekap jumlah transaksi dan total pemasukan lunas untuk setiap cabang lomba.
     *
     * @return Collection<int, object>
     */
    public function recapPerCompetition(): Collection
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

        $competitionIdsWithPayments = $stats->keys()->all();

        return Competition::withTrashed()
            ->where(function (Builder $query) use ($competitionIdsWithPayments): void {
                $query->whereNull('deleted_at');
                if ($competitionIdsWithPayments !== []) {
                    $query->orWhereIn('id', $competitionIdsWithPayments);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'fee', 'deleted_at'])
            ->map(function (Competition $competition) use ($stats): object {
                $row = $stats->get($competition->id);

                return (object) [
                    'id' => $competition->id,
                    'name' => $competition->trashed() ? $competition->name.' (Arsip)' : $competition->name,
                    'fee' => $competition->fee,
                    'lunas_count' => (int) ($row->lunas_count ?? 0),
                    'menunggu_count' => (int) ($row->menunggu_count ?? 0),
                    'gagal_count' => (int) ($row->gagal_count ?? 0),
                    'kedaluwarsa_count' => (int) ($row->kedaluwarsa_count ?? 0),
                    'total_pemasukan' => (int) ($row->total_pemasukan ?? 0),
                ];
            });
    }

    /**
     * Unduh laporan keuangan dalam format Excel SpreadsheetML (.xls) berisi 2 worksheet.
     *
     * @param  Collection<int, Payment>  $payments
     * @param  Collection<int, object>  $recapPerCompetition
     */
    public function streamExcelDownload(Collection $payments, Collection $recapPerCompetition, string $timestamp): StreamedResponse
    {
        $filename = "laporan-keuangan-himasi-cup-{$timestamp}.xls";

        return response()->streamDownload(function () use ($payments, $recapPerCompetition): void {
            $escape = static fn ($value): string => htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

            echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
            echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
            echo "<Styles>\n";
            echo "  <Style ss:ID=\"Header\"><Font ss:Bold=\"1\"/><Interior ss:Color=\"#D8AE5B\" ss:Pattern=\"Solid\"/></Style>\n";
            echo "  <Style ss:ID=\"Money\"><NumberFormat ss:Format=\"#,##0\"/></Style>\n";
            echo "</Styles>\n";

            // Worksheet 1: Daftar Transaksi
            echo "<Worksheet ss:Name=\"Transaksi\"><Table>\n";
            $headers = [
                'No', 'Order ID', 'Kode Pendaftaran', 'Peserta', 'Tim',
                'Cabang Lomba', 'Nominal (Rp)', 'Status', 'Metode', 'Tanggal Dibuat', 'Tanggal Lunas',
            ];
            echo '<Row>';
            foreach ($headers as $header) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$escape($header).'</Data></Cell>';
            }
            echo "</Row>\n";

            foreach ($payments as $index => $payment) {
                $registration = $payment->registration;
                echo '<Row>';
                echo '<Cell><Data ss:Type="Number">'.($index + 1).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($payment->order_id).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($registration?->registration_code ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($registration?->user?->name ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($registration?->team_name ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($registration?->competition?->name ?? '-').'</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">'.((int) $payment->amount).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape(ucfirst($payment->status)).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($payment->payment_type ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($payment->created_at?->format('Y-m-d H:i') ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($payment->paid_at?->format('Y-m-d H:i') ?? '-').'</Data></Cell>';
                echo "</Row>\n";
            }
            echo "</Table></Worksheet>\n";

            // Worksheet 2: Rekap per Cabang
            echo "<Worksheet ss:Name=\"Rekap per Cabang\"><Table>\n";
            $recapHeaders = ['Cabang Lomba', 'Lunas', 'Menunggu', 'Gagal', 'Kedaluwarsa', 'Total Pemasukan (Rp)'];
            echo '<Row>';
            foreach ($recapHeaders as $header) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$escape($header).'</Data></Cell>';
            }
            echo "</Row>\n";

            foreach ($recapPerCompetition as $row) {
                echo '<Row>';
                echo '<Cell><Data ss:Type="String">'.$escape($row->name).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $row->lunas_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $row->menunggu_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $row->gagal_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $row->kedaluwarsa_count).'</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">'.((int) $row->total_pemasukan).'</Data></Cell>';
                echo "</Row>\n";
            }
            echo "</Table></Worksheet>\n";
            echo "</Workbook>\n";
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Unduh laporan keuangan dalam format CSV UTF-8 dengan perlindungan CSV Injection.
     *
     * @param  Collection<int, Payment>  $payments
     */
    public function streamCsvDownload(Collection $payments, string $timestamp): StreamedResponse
    {
        $filename = "laporan-keuangan-himasi-cup-{$timestamp}.csv";

        return response()->streamDownload(function () use ($payments): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");

            $safeCell = static function ($value): string {
                $text = (string) ($value ?? '');
                if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
                    return "'".$text;
                }

                return $text;
            };

            fputcsv($output, [
                'No', 'Order ID', 'Kode Pendaftaran', 'Peserta', 'Tim',
                'Cabang Lomba', 'Nominal', 'Status', 'Metode', 'Tanggal Dibuat', 'Tanggal Lunas',
            ]);

            foreach ($payments as $index => $payment) {
                $registration = $payment->registration;
                fputcsv($output, [
                    $index + 1,
                    $safeCell($payment->order_id),
                    $safeCell($registration?->registration_code ?? '-'),
                    $safeCell($registration?->user?->name ?? '-'),
                    $safeCell($registration?->team_name ?? '-'),
                    $safeCell($registration?->competition?->name ?? '-'),
                    (int) $payment->amount,
                    ucfirst($payment->status),
                    $safeCell($payment->payment_type ?? '-'),
                    $payment->created_at?->format('Y-m-d H:i') ?? '-',
                    $payment->paid_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
