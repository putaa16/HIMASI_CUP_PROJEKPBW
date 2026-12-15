<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\{FileVerificationStatus, PaymentStatus};
use App\Http\Controllers\Controller;
use App\Http\Requests\{ReuploadFilesRequest, StoreRegistrationRequest};
use App\Models\{Competition, Payment, Registration};
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function form(Competition $lomba)
    {
        if ($alasan = $lomba->alasanTutup()) {
            return redirect()->route('lomba.show', $lomba)->with('ok', $alasan);
        }

        return view('lomba.form', compact('lomba'));
    }

    public function store(StoreRegistrationRequest $r, Competition $lomba)
    {
        $storedPaths = [];

        try {
            $registration = DB::transaction(function () use ($r, $lomba, &$storedPaths) {
                $c = Competition::lockForUpdate()->findOrFail($lomba->id);
                $alasan = $c->alasanTutup();
                if (!$alasan && $c->registrations()->where('user_id', $r->user()->id)->exists()) {
                    $alasan = 'Kamu sudah mendaftar lomba ini.';
                }
                if ($alasan) {
                    throw ValidationException::withMessages(['umum' => $alasan]);
                }

                $artworkPath = null;
                if ($c->needs_artwork) {
                    $artworkPath = $r->file('karya')->store('karya', 'local');
                    $storedPaths[] = $artworkPath;
                }

                $reg = $c->registrations()->create([
                    'user_id' => $r->user()->id,
                    'team_name' => $c->max_members > 1 ? $r->input('team_name') : null,
                    'artwork_path' => $artworkPath,
                ]);

                for ($i = 0; $i < $c->max_members; $i++) {
                    if (!$r->hasFile("ktm.$i")) {
                        continue;
                    }
                    $ktmPath = $r->file("ktm.$i")->store('ktm', 'local');
                    $storedPaths[] = $ktmPath;
                    $reg->members()->create([
                        'name' => $r->input("nama.$i"),
                        'ktm_path' => $ktmPath,
                    ]);
                }

                Payment::create([
                    'registration_id' => $reg->id,
                    'order_id' => 'HC-' . now()->format('YmdHis') . '-' . str_pad((string) $reg->id, 5, '0', STR_PAD_LEFT),
                    'amount' => $c->fee,
                    'status' => PaymentStatus::Menunggu->value,
                    'expires_at' => now()->addHours(24),
                ]);

                $this->activityLogs->record(
                    'Mendaftar cabang lomba',
                    $reg,
                    ($reg->registration_code ?: '#' . $reg->id) . ' — ' . $c->name,
                    $r->user()->id,
                    $r
                );

                return $reg;
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return redirect()->route('peserta.tagihan', $registration->id)
            ->with('ok', 'Pendaftaran terkirim. Lanjutkan pembayaran dalam 24 jam.');
    }

    public function riwayat(Request $r)
    {
        return view('lomba.riwayat', [
            'daftar' => Registration::with('competition', 'members', 'payment', 'paidPayment')
                ->where('user_id', $r->user()->id)
                ->latest()
                ->get(),
        ]);
    }

    public function reupload(ReuploadFilesRequest $r, Registration $registration)
    {
        $registration->load(['competition', 'members']);

        if ($registration->file_status !== FileVerificationStatus::Ditolak->value) {
            return redirect()->route('peserta.tagihan', $registration)
                ->withErrors(['berkas' => 'Unggah ulang berkas hanya tersedia saat status berkas ditolak panitia.']);
        }

        $hasAnyFile = ($registration->competition->needs_artwork && $r->hasFile('karya'));
        foreach ($registration->members as $member) {
            if ($r->hasFile("ktm.{$member->id}")) {
                $hasAnyFile = true;
                break;
            }
        }

        if (!$hasAnyFile) {
            return back()->withErrors(['berkas' => 'Pilih minimal satu berkas (KTM atau karya) untuk diunggah ulang.']);
        }

        $oldPaths = [];
        $newPaths = [];

        try {
            DB::transaction(function () use ($r, $registration, &$oldPaths, &$newPaths) {
                $locked = Registration::with('members')->lockForUpdate()->findOrFail($registration->id);
                if ($locked->file_status !== FileVerificationStatus::Ditolak->value) {
                    return;
                }

                foreach ($locked->members as $member) {
                    $field = "ktm.{$member->id}";
                    if ($r->hasFile($field)) {
                        $stored = $r->file($field)->store('ktm', 'local');
                        $newPaths[] = $stored;
                        if ($member->ktm_path) {
                            $oldPaths[] = $member->ktm_path;
                        }
                        $member->update(['ktm_path' => $stored]);
                    }
                }

                if ($locked->competition->needs_artwork && $r->hasFile('karya')) {
                    $storedArt = $r->file('karya')->store('karya', 'local');
                    $newPaths[] = $storedArt;
                    if ($locked->artwork_path) {
                        $oldPaths[] = $locked->artwork_path;
                    }
                    $locked->artwork_path = $storedArt;
                }

                $locked->file_status = FileVerificationStatus::Menunggu->value;
                $locked->note = null;
                $locked->verified_by = null;
                $locked->verified_at = null;
                $locked->save();

                $this->activityLogs->record(
                    'Mengunggah ulang berkas pendaftaran',
                    $locked,
                    ($locked->registration_code ?: '#' . $locked->id) . ' — ' . count($newPaths) . ' berkas diperbarui',
                    $r->user()->id,
                    $r
                );
            });
        } catch (\Throwable $e) {
            foreach ($newPaths as $p) {
                Storage::disk('local')->delete($p);
            }
            throw $e;
        }

        foreach ($oldPaths as $oldPath) {
            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }
        }

        return redirect()->route('peserta.tagihan', $registration)
            ->with('ok', 'Berkas perbaikan berhasil diunggah. Status berkas kembali menunggu verifikasi panitia.');
    }
}
