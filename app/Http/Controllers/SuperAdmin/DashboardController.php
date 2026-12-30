<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateSettingsRequest;
use App\Models\ActivityLog;
use App\Models\PasswordResetRequest;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\ContactPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Controller dashboard pengawasan, pengaturan global acara, dan log aktivitas untuk Super Admin.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly ActivityLogService $activityLogs,
        private readonly ContactPageService $contactPage,
    ) {}

    public function index(): View
    {
        $counts = [
            'pengguna' => User::count(),
            'peserta' => User::where('role', UserRole::Peserta->value)->count(),
            'pendaftar' => Registration::count(),
            'permohonan_reset' => PasswordResetRequest::pending()->count(),
        ];

        $users = User::latest()->paginate(15);
        $logs = ActivityLog::with('user')->latest()->limit(10)->get();
        $settings = Setting::getMany(['registration_open', 'event_date', 'deadline', 'contacts', 'whatsapp_group']);
        $contact = $this->contactPage->load();
        $queueHealth = [
            'stale_jobs' => Schema::hasTable('jobs')
                ? DB::table('jobs')->where('created_at', '<=', now()->subMinutes(2)->timestamp)->count()
                : 0,
            'failed_jobs' => Schema::hasTable('failed_jobs')
                ? DB::table('failed_jobs')->count()
                : 0,
        ];

        return view('superadmin.dashboard', compact('counts', 'users', 'logs', 'settings', 'contact', 'queueHealth'));
    }

    public function updateSettings(UpdateSettingsRequest $request): RedirectResponse
    {
        foreach ($request->validated() as $key => $value) {
            Setting::setValue($key, $value);
        }

        $this->activityLogs->record(
            'Memperbarui pengaturan acara',
            null,
            'Tanggal, batas pendaftaran, kontak, dan tautan grup WA.',
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Pengaturan acara disimpan.');
    }

    public function logs(Request $request): View
    {
        $group = (string) $request->query('group', 'all');
        if (! in_array($group, ['all', 'pengurus', 'peserta'], true)) {
            $group = 'all';
        }

        $baseQuery = ActivityLog::with('user');

        if ($request->filled('q')) {
            $term = addcslashes(trim((string) $request->query('q')), '%_\\');
            $baseQuery->where(function ($subQuery) use ($term): void {
                $subQuery->where('action', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
                    ->orWhere('ip_address', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$term.'%')
                        ->orWhere('username', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('user_id')) {
            $baseQuery->where('user_id', (int) $request->query('user_id'));
        }

        if ($request->filled('from')) {
            $baseQuery->whereDate('created_at', '>=', (string) $request->query('from'));
        }

        if ($request->filled('to')) {
            $baseQuery->whereDate('created_at', '<=', (string) $request->query('to'));
        }

        $pengurusLogs = (clone $baseQuery)
            ->where(function ($q): void {
                $q->whereNull('user_id')
                    ->orWhereHas('user', fn ($u) => $u->where('role', '!=', UserRole::Peserta->value));
            })
            ->latest('id')
            ->paginate(15, ['*'], 'pengurus_page')
            ->withQueryString();

        $pesertaLogs = (clone $baseQuery)
            ->whereHas('user', fn ($u) => $u->where('role', UserRole::Peserta->value))
            ->latest('id')
            ->paginate(15, ['*'], 'peserta_page')
            ->withQueryString();

        $pengurusActors = User::where('role', '!=', UserRole::Peserta->value)
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role']);
        $pesertaActors = User::where('role', UserRole::Peserta->value)
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'role']);

        return view('superadmin.logs', compact(
            'pengurusLogs',
            'pesertaLogs',
            'pengurusActors',
            'pesertaActors',
            'group'
        ));
    }
}
