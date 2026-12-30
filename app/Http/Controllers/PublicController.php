<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\Setting;
use App\Services\ContactPageService;
use Illuminate\View\View;

/**
 * Controller halaman portal publik yang dapat diakses tanpa login (Beranda, Daftar Lomba, Detail Lomba, Kontak).
 */
class PublicController extends Controller
{
    public function home(): View
    {
        $lomba = Competition::where('active', true)
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->get();
        $settings = Setting::getMany(['registration_open', 'event_date', 'deadline']);

        return view('public.home', [
            'lomba' => $lomba,
            'registrationOpen' => $settings['registration_open'],
            'eventDate' => $settings['event_date'],
            'deadline' => $settings['deadline'],
        ]);
    }

    public function index(): View
    {
        $lomba = Competition::where('active', true)
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->get();

        return view('public.lomba.index', compact('lomba'));
    }

    public function show(Competition $lomba): View
    {
        abort_unless($lomba->active, 404);
        $schedule = Setting::getMany(['registration_open', 'deadline']);

        return view('public.lomba.show', [
            'lomba' => $lomba,
            'globalOpen' => $schedule['registration_open'],
            'globalDeadline' => $schedule['deadline'],
        ]);
    }

    public function contact(ContactPageService $contactPage): View
    {
        return view('public.kontak', [
            'contact' => $contactPage->load(),
        ]);
    }
}
