<?php

namespace App\Http\Controllers\Ketua;

use App\Enums\{FileVerificationStatus, PaymentStatus};
use App\Http\Controllers\Controller;
use App\Models\{Competition, Payment, Registration};
use Illuminate\Http\Request;

class RecapController extends Controller
{
    public function index(Request $r)
    {
        $competitions = Competition::withCount([
            'registrations',
            'registrations as verified_count' => fn ($q) => $q->where('file_status', FileVerificationStatus::Disetujui->value),
            'registrations as paid_count' => fn ($q) => $q->whereHas('paidPayment'),
            'registrations as active_slot_count' => fn ($q) => $q->whereHas('payments', function ($p) {
                $p->where('status', PaymentStatus::Lunas->value)
                    ->orWhere(function ($waiting) {
                        $waiting->where('status', PaymentStatus::Menunggu->value)
                            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>', now()));
                    });
            }),
        ])->orderBy('name')->get();

        $query = Registration::with('competition', 'user', 'members', 'payment', 'paidPayment');

        if ($r->filled('q')) {
            $term = trim((string) $r->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('registration_code', 'like', '%' . $term . '%')
                    ->orWhere('team_name', 'like', '%' . $term . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $term . '%'));
            });
        }

        if ($r->filled('lomba')) {
            $query->where('competition_id', (int) $r->query('lomba'));
        }

        $registrations = $query->latest()->paginate(20)->withQueryString();
        $totalRegistrations = Registration::count();
        $pemasukan = Payment::where('status', PaymentStatus::Lunas->value)->sum('amount');

        return view('pengelola.ketua', compact(
            'registrations',
            'competitions',
            'pemasukan',
            'totalRegistrations'
        ));
    }
}
