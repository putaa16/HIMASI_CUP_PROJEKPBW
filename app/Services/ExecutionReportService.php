<?php

namespace App\Services;

use App\Enums\FileVerificationStatus;
use App\Enums\PaymentStatus;
use App\Models\Competition;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service rekap pelaksanaan dan ekspor laporan (Excel & tampilan cetak PDF) untuk Ketua Pelaksana.
 */
class ExecutionReportService
{
    /**
     * Ambil daftar cabang lomba beserta agregat total pendaftar, berkas disetujui, lunas, dan slot kuota aktif.
     *
     * @return Collection<int, Competition>
     */
    public function competitionsRecap(): Collection
    {
        return Competition::withTrashed()
            ->where(function (Builder $query): void {
                $query->whereNull('deleted_at')
                    ->orWhereHas('registrations');
            })
            ->withCount([
                'registrations',
                'registrations as verified_count' => fn ($query) => $query->where('file_status', FileVerificationStatus::Disetujui->value),
                'registrations as paid_count' => fn ($query) => $query->whereHas('paidPayment'),
                'registrations as active_slot_count' => fn ($query) => $query->occupyingQuota(),
            ])->orderBy('name')->get();
    }

    /**
     * Bangun query daftar pendaftaran peserta dengan filter pencarian (`q`), cabang lomba (`lomba`),
     * pintasan peserta sah (`sah`), status berkas (`berkas`), dan status pembayaran (`bayar`).
     */
    public function filteredRegistrationsQuery(Request $request): Builder
    {
        $query = Registration::with('competition', 'user', 'members', 'payment', 'paidPayment');

        if ($request->filled('q')) {
            $term = addcslashes(trim((string) $request->query('q')), '%_\\');
            $query->where(function (Builder $subQuery) use ($term): void {
                $subQuery->where('registration_code', 'like', '%'.$term.'%')
                    ->orWhere('team_name', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('lomba')) {
            $query->where('competition_id', (int) $request->query('lomba'));
        }

        if ($request->boolean('sah')) {
            $query->where('file_status', FileVerificationStatus::Disetujui->value)
                ->whereHas('paidPayment');
        } else {
            $fileStatus = (string) $request->query('berkas', '');
            if (in_array($fileStatus, FileVerificationStatus::values(), true)) {
                $query->where('file_status', $fileStatus);
            }

            $payStatus = (string) $request->query('bayar', '');
            if ($payStatus === PaymentStatus::Lunas->value) {
                $query->whereHas('paidPayment');
            } elseif (in_array($payStatus, PaymentStatus::values(), true)) {
                $query->whereDoesntHave('paidPayment')
                    ->whereHas('payment', fn (Builder $paymentQuery) => $paymentQuery->where('status', $payStatus));
            }
        }

        return $query;
    }

    /**
     * Hitung ringkasan eksekutif pelaksanaan perlombaan.
     *
     * @param  Collection<int, Competition>  $competitions
     * @return array{total_registrations: int, total_competitions: int, total_verified: int, total_paid: int, total_qualified: int, pemasukan: int}
     */
    public function summaryStats(Collection $competitions): array
    {
        return [
            'total_registrations' => Registration::count(),
            'total_competitions' => $competitions->count(),
            'total_verified' => (int) $competitions->sum('verified_count'),
            'total_paid' => (int) $competitions->sum('paid_count'),
            'total_qualified' => Registration::where('file_status', FileVerificationStatus::Disetujui->value)
                ->whereHas('paidPayment')
                ->count(),
            'pemasukan' => (int) Payment::where('status', PaymentStatus::Lunas->value)->sum('amount'),
        ];
    }

    /**
     * Unduh laporan pelaksanaan dalam format Excel SpreadsheetML (.xls) berisi 2 worksheet:
     * Ringkasan & Rekap per Kategori serta Daftar Peserta.
     *
     * @param  Collection<int, Registration>  $registrations
     * @param  Collection<int, Competition>  $competitions
     * @param  array{total_registrations: int, total_competitions: int, total_verified: int, total_paid: int, pemasukan: int}  $summary
     */
    public function streamExcelDownload(
        Collection $registrations,
        Collection $competitions,
        array $summary,
        string $timestamp,
        ?string $filterLabel = null,
    ): StreamedResponse {
        $filename = "laporan-pelaksanaan-himasi-cup-{$timestamp}.xls";

        return response()->streamDownload(function () use ($registrations, $competitions, $summary, $filterLabel): void {
            $escape = static function ($value): string {
                $text = (string) ($value ?? '');
                if ($text !== '' && in_array($text[0], ['=', '+', '-', '@'], true)) {
                    $text = "'".$text;
                }

                return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            };

            echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
            echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
            echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
            echo "<Styles>\n";
            echo "  <Style ss:ID=\"Title\"><Font ss:Bold=\"1\" ss:Size=\"13\"/></Style>\n";
            echo "  <Style ss:ID=\"Header\"><Font ss:Bold=\"1\" ss:Color=\"#FFFFFF\"/><Interior ss:Color=\"#1E3A8A\" ss:Pattern=\"Solid\"/></Style>\n";
            echo "  <Style ss:ID=\"Total\"><Font ss:Bold=\"1\"/><Interior ss:Color=\"#E2E8F0\" ss:Pattern=\"Solid\"/></Style>\n";
            echo "  <Style ss:ID=\"Money\"><NumberFormat ss:Format=\"#,##0\"/></Style>\n";
            echo "  <Style ss:ID=\"TotalMoney\"><Font ss:Bold=\"1\"/><Interior ss:Color=\"#E2E8F0\" ss:Pattern=\"Solid\"/><NumberFormat ss:Format=\"#,##0\"/></Style>\n";
            echo "</Styles>\n";

            // Worksheet 1: Ringkasan & Rekap per Cabang
            echo "<Worksheet ss:Name=\"Ringkasan &amp; Rekap\"><Table>\n";
            echo '<Row><Cell ss:StyleID="Title"><Data ss:Type="String">Laporan Pelaksanaan HIMASI-Cup</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Dicetak pada</Data></Cell><Cell><Data ss:Type="String">'.$escape(now('Asia/Jakarta')->format('d/m/Y H:i').' WIB').'</Data></Cell></Row>'."\n";
            if ($filterLabel) {
                echo '<Row><Cell><Data ss:Type="String">Filter Peserta</Data></Cell><Cell><Data ss:Type="String">'.$escape($filterLabel).'</Data></Cell></Row>'."\n";
            }
            echo "<Row/>\n";

            echo '<Row><Cell ss:StyleID="Header"><Data ss:Type="String">Ringkasan</Data></Cell><Cell ss:StyleID="Header"><Data ss:Type="String">Nilai</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Total Pendaftar</Data></Cell><Cell><Data ss:Type="Number">'.$summary['total_registrations'].'</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Jumlah Cabang Lomba</Data></Cell><Cell><Data ss:Type="Number">'.$summary['total_competitions'].'</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Berkas Terverifikasi</Data></Cell><Cell><Data ss:Type="Number">'.$summary['total_verified'].'</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Pembayaran Lunas</Data></Cell><Cell><Data ss:Type="Number">'.$summary['total_paid'].'</Data></Cell></Row>'."\n";
            echo '<Row><Cell><Data ss:Type="String">Total Pemasukan Lunas (Rp)</Data></Cell><Cell ss:StyleID="Money"><Data ss:Type="Number">'.$summary['pemasukan'].'</Data></Cell></Row>'."\n";
            echo "<Row/>\n";

            $recapHeaders = ['No', 'Cabang Lomba', 'Total Pendaftar', 'Terverifikasi', 'Lunas', 'Kuota', 'Sisa Kuota'];
            echo '<Row>';
            foreach ($recapHeaders as $header) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$escape($header).'</Data></Cell>';
            }
            echo "</Row>\n";

            foreach ($competitions as $index => $item) {
                $quotaLabel = $item->quota !== null ? (string) $item->quota : 'Tanpa batas';
                $remainingLabel = $item->quota !== null
                    ? max(0, (int) $item->quota - (int) ($item->active_slot_count ?? 0)).' / '.$item->quota
                    : 'Tanpa batas';

                echo '<Row>';
                echo '<Cell><Data ss:Type="Number">'.($index + 1).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($item->name).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $item->registrations_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $item->verified_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="Number">'.((int) $item->paid_count).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($quotaLabel).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($remainingLabel).'</Data></Cell>';
                echo "</Row>\n";
            }

            echo '<Row>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="String"></Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="String">Total Keseluruhan</Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">'.((int) $competitions->sum('registrations_count')).'</Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">'.$summary['total_verified'].'</Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="Number">'.$summary['total_paid'].'</Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="String">-</Data></Cell>';
            echo '<Cell ss:StyleID="Total"><Data ss:Type="String">-</Data></Cell>';
            echo "</Row>\n";
            echo "</Table></Worksheet>\n";

            // Worksheet 2: Daftar Peserta
            echo "<Worksheet ss:Name=\"Daftar Peserta\"><Table>\n";
            $participantHeaders = [
                'No', 'Kode Pendaftaran', 'Nama Peserta / Akun', 'No. WhatsApp',
                'Nama Tim', 'Anggota Tim', 'Cabang Lomba', 'Status Berkas',
                'Status Pembayaran', 'Nominal (Rp)', 'Tanggal Daftar',
            ];
            echo '<Row>';
            foreach ($participantHeaders as $header) {
                echo '<Cell ss:StyleID="Header"><Data ss:Type="String">'.$escape($header).'</Data></Cell>';
            }
            echo "</Row>\n";

            foreach ($registrations as $index => $reg) {
                $memberNames = $reg->members->pluck('name')->filter()->implode(', ');
                $amount = (int) ($reg->paidPayment?->amount ?? $reg->payment?->amount ?? $reg->competition?->fee ?? 0);

                echo '<Row>';
                echo '<Cell><Data ss:Type="Number">'.($index + 1).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->registration_code ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->user?->name ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->user?->phone ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->team_name ?: '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($memberNames !== '' ? $memberNames : '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->competition?->name ?? '-').'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape(ucfirst((string) $reg->file_status)).'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape(ucfirst((string) $reg->latestPaymentStatus())).'</Data></Cell>';
                echo '<Cell ss:StyleID="Money"><Data ss:Type="Number">'.$amount.'</Data></Cell>';
                echo '<Cell><Data ss:Type="String">'.$escape($reg->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-').'</Data></Cell>';
                echo "</Row>\n";
            }

            echo "</Table></Worksheet>\n";
            echo "</Workbook>\n";
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }
}
