<?php

namespace App\Http\Controllers\Ketua;

use App\Enums\FileVerificationStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Payment;
use App\Models\Registration;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller rekap pelaksanaan dan monitoring kuota bersifat read-only untuk Ketua Pelaksana.
 */
class RecapController extends Controller
{
    public function index(Request $request): View
    {
        $competitions = Competition::withCount([
            'registrations',
            'registrations as verified_count' => fn ($query) => $query->where('file_status', FileVerificationStatus::Disetujui->value),
            'registrations as paid_count' => fn ($query) => $query->whereHas('paidPayment'),
            'registrations as active_slot_count' => fn ($query) => $query->occupyingQuota(),
        ])->orderBy('name')->get();

        $query = Registration::with('competition', 'user', 'members', 'payment', 'paidPayment');

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('registration_code', 'like', '%'.$term.'%')
                    ->orWhere('team_name', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('lomba')) {
            $query->where('competition_id', (int) $request->query('lomba'));
        }

        $registrations = $query->latest()->paginate(20)->withQueryString();
        $totalRegistrations = Registration::count();
        $pemasukan = Payment::where('status', PaymentStatus::Lunas->value)->sum('amount');

        return view('ketua.index', compact(
            'registrations',
            'competitions',
            'pemasukan',
            'totalRegistrations'
        ));
    }
}
