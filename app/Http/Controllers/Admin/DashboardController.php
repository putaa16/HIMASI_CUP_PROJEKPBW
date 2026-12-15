<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FileVerificationStatus;
use App\Http\Controllers\Controller;
use App\Models\{Competition, Registration};

class DashboardController extends Controller
{
    public function index()
    {
        $counts = [
            'pendaftar' => Registration::count(),
            'menunggu' => Registration::where('file_status', FileVerificationStatus::Menunggu->value)->count(),
            'terverifikasi' => Registration::where('file_status', FileVerificationStatus::Disetujui->value)->count(),
        ];

        $rekap = Competition::withCount('registrations')->orderBy('name')->get();

        return view('pengelola.dashboard', compact('counts', 'rekap'));
    }
}
