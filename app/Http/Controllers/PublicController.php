<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\Setting;
use App\Services\ContactPageService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller halaman portal publik yang dapat diakses tanpa login (Beranda, Daftar Lomba, Detail Lomba, Kontak).
 */
class PublicController extends Controller
{
    public function home(Request $request): View
    {
        $lomba = Competition::where('active', true)
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->get();
        $settings = Setting::getMany(['registration_open', 'event_date', 'deadline']);

        return view('public.home', [
            'lomba' => $lomba,
            'registeredMap' => $this->registeredCompetitionMap($request),
            'registrationOpen' => $settings['registration_open'],
            'eventDate' => $settings['event_date'],
            'deadline' => $settings['deadline'],
        ]);
    }

    public function index(Request $request): View
    {
        $lomba = Competition::where('active', true)
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->get();
        $registeredMap = $this->registeredCompetitionMap($request);

        return view('public.lomba.index', compact('lomba', 'registeredMap'));
    }

    public function show(Request $request, Competition $lomba): View
    {
        abort_unless($lomba->active, 404);
        $schedule = Setting::getMany(['registration_open', 'deadline']);
        $existingRegistration = null;

        if ($request->user()?->role === UserRole::Peserta->value) {
            $existingRegistration = $lomba->registrations()
                ->where('user_id', $request->user()->id)
                ->latest('id')
                ->first();
        }

        return view('public.lomba.show', [
            'lomba' => $lomba,
            'existingRegistration' => $existingRegistration,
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

    /**
     * Peta competition_id => registration_id milik peserta yang sedang login.
     *
     * @return array<int, int>
     */
    private function registeredCompetitionMap(Request $request): array
    {
        if ($request->user()?->role !== UserRole::Peserta->value) {
            return [];
        }

        return Registration::where('user_id', $request->user()->id)
            ->pluck('id', 'competition_id')
            ->all();
    }
}
