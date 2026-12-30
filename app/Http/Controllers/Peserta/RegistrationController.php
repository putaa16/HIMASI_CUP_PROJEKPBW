<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\FileVerificationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Peserta\ReuploadFilesRequest;
use App\Http\Requests\Peserta\StoreRegistrationRequest;
use App\Models\Competition;
use App\Models\Payment;
use App\Models\Registration;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Controller alur pendaftaran lomba peserta (formulir, simpan pendaftaran + berkas, riwayat, dan unggah ulang berkas ditolak).
 */
class RegistrationController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function form(Competition $lomba): View|RedirectResponse
    {
        if ($alasan = $lomba->alasanTutup()) {
            return redirect()->route('lomba.show', $lomba)->with('error', $alasan);
        }

        return view('peserta.pendaftaran-form', compact('lomba'));
    }

    public function store(StoreRegistrationRequest $request, Competition $lomba): RedirectResponse
    {
        $storedPaths = [];

        try {
            $registration = DB::transaction(function () use ($request, $lomba, &$storedPaths): Registration {
                $competition = Competition::lockForUpdate()->findOrFail($lomba->id);

                $alasan = $competition->alasanTutup();
                if (! $alasan && $competition->registrations()->where('user_id', $request->user()->id)->exists()) {
                    $alasan = 'Kamu sudah mendaftar lomba ini.';
                }
                if ($alasan) {
                    throw ValidationException::withMessages(['umum' => $alasan]);
                }

                $artworkPath = null;
                if ($competition->needs_artwork) {
                    $artworkPath = $request->file('karya')->store('karya', 'local');
                    $storedPaths[] = $artworkPath;
                }

                $registration = $competition->registrations()->create([
                    'user_id' => $request->user()->id,
                    'team_name' => $competition->max_members > 1 ? $request->input('team_name') : null,
                    'artwork_path' => $artworkPath,
                ]);

                for ($i = 0; $i < $competition->max_members; $i++) {
                    if (! $request->hasFile("ktm.{$i}")) {
                        continue;
                    }

                    $ktmPath = $request->file("ktm.{$i}")->store('ktm', 'local');
                    $storedPaths[] = $ktmPath;

                    $registration->members()->create([
                        'name' => $request->input("nama.{$i}"),
                        'ktm_path' => $ktmPath,
                    ]);
                }

                $isFree = (int) $competition->fee <= 0;

                Payment::create([
                    'registration_id' => $registration->id,
                    'order_id' => 'HC-'.now()->format('YmdHis').'-'.str_pad((string) $registration->id, 5, '0', STR_PAD_LEFT),
                    'amount' => (int) $competition->fee,
                    'status' => $isFree ? PaymentStatus::Lunas->value : PaymentStatus::Menunggu->value,
                    'payment_type' => $isFree ? 'gratis' : null,
                    'paid_at' => $isFree ? now() : null,
                    'expires_at' => $isFree ? null : now()->addHours(24),
                ]);

                $this->activityLogs->record(
                    'Mendaftar cabang lomba',
                    $registration,
                    ($registration->registration_code ?: '#'.$registration->id).' — '.$competition->name,
                    $request->user()->id,
                    $request
                );

                return $registration;
            });
        } catch (\Throwable $e) {
            $this->deleteLocalFiles($storedPaths);
            throw $e;
        }

        $okMessage = (int) $lomba->fee <= 0
            ? 'Pendaftaran lomba gratis berhasil dikirim dan langsung berstatus lunas.'
            : 'Pendaftaran terkirim. Lanjutkan pembayaran dalam 24 jam.';

        return redirect()->route('peserta.tagihan', $registration->id)
            ->with('ok', $okMessage);
    }

    public function riwayat(Request $request): View
    {
        $daftar = Registration::with('competition', 'members', 'payment', 'paidPayment')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return view('peserta.riwayat', compact('daftar'));
    }

    public function reupload(ReuploadFilesRequest $request, Registration $registration): RedirectResponse
    {
        $registration->load(['competition', 'members']);

        if (! $registration->isFileRejected()) {
            return redirect()->route('peserta.tagihan', $registration)
                ->withErrors(['berkas' => 'Unggah ulang berkas hanya tersedia saat status berkas ditolak panitia.']);
        }

        $hasAnyFile = $registration->competition->needs_artwork && $request->hasFile('karya');
        foreach ($registration->members as $member) {
            if ($request->hasFile("ktm.{$member->id}")) {
                $hasAnyFile = true;
                break;
            }
        }

        if (! $hasAnyFile) {
            return back()->withErrors(['berkas' => 'Pilih minimal satu berkas (KTM atau karya) untuk diunggah ulang.']);
        }

        $oldPaths = [];
        $newPaths = [];

        try {
            DB::transaction(function () use ($request, $registration, &$oldPaths, &$newPaths): void {
                $locked = Registration::with('members', 'competition')->lockForUpdate()->findOrFail($registration->id);
                if (! $locked->isFileRejected()) {
                    return;
                }

                foreach ($locked->members as $member) {
                    $field = "ktm.{$member->id}";
                    if ($request->hasFile($field)) {
                        $stored = $request->file($field)->store('ktm', 'local');
                        $newPaths[] = $stored;
                        if ($member->ktm_path) {
                            $oldPaths[] = $member->ktm_path;
                        }
                        $member->update(['ktm_path' => $stored]);
                    }
                }

                if ($locked->competition->needs_artwork && $request->hasFile('karya')) {
                    $storedArtwork = $request->file('karya')->store('karya', 'local');
                    $newPaths[] = $storedArtwork;
                    if ($locked->artwork_path) {
                        $oldPaths[] = $locked->artwork_path;
                    }
                    $locked->artwork_path = $storedArtwork;
                }

                $locked->file_status = FileVerificationStatus::Menunggu->value;
                $locked->note = null;
                $locked->verified_by = null;
                $locked->verified_at = null;
                $locked->save();

                $this->activityLogs->record(
                    'Mengunggah ulang berkas pendaftaran',
                    $locked,
                    ($locked->registration_code ?: '#'.$locked->id).' — '.count($newPaths).' berkas diperbarui',
                    $request->user()->id,
                    $request
                );
            });
        } catch (\Throwable $e) {
            $this->deleteLocalFiles($newPaths);
            throw $e;
        }

        $this->deleteLocalFiles($oldPaths);

        return redirect()->route('peserta.tagihan', $registration)
            ->with('ok', 'Berkas perbaikan berhasil diunggah. Status berkas kembali menunggu verifikasi panitia.');
    }

    /**
     * Hapus daftar berkas lokal (dipakai saat rollback error atau membersihkan berkas lama setelah diganti).
     *
     * @param  list<string>  $paths
     */
    private function deleteLocalFiles(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }
}
