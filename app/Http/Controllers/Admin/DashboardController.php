<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FileVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\Competition;
use App\Models\Registration;
use Illuminate\View\View;

/**
 * Controller dashboard ringkasan operasional untuk peran Admin.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $counts = [
            'pendaftar' => Registration::count(),
            'menunggu' => Registration::where('file_status', FileVerificationStatus::Menunggu->value)->count(),
            'terverifikasi' => Registration::where('file_status', FileVerificationStatus::Disetujui->value)->count(),
        ];

        $rekap = Competition::withCount('registrations')
            ->orderBy('name')
            ->get();

        return view('admin.dashboard', compact('counts', 'rekap'));
    }
}
