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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller dashboard pengawasan, pengaturan global acara, dan log aktivitas untuk Super Admin.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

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
        $settings = Setting::getMany(['event_date', 'deadline', 'contacts', 'whatsapp_group']);

        return view('superadmin.dashboard', compact('counts', 'users', 'logs', 'settings'));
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
        $query = ActivityLog::with('user');

        if ($request->filled('q')) {
            $term = trim((string) $request->query('q'));
            $query->where(function ($subQuery) use ($term): void {
                $subQuery->where('action', 'like', '%'.$term.'%')
                    ->orWhere('description', 'like', '%'.$term.'%')
                    ->orWhere('ip_address', 'like', '%'.$term.'%')
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', '%'.$term.'%')
                        ->orWhere('username', 'like', '%'.$term.'%'));
            });
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', (int) $request->query('user_id'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $request->query('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $request->query('to'));
        }

        $logs = $query->latest('id')->paginate(20)->withQueryString();
        $actors = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        return view('superadmin.logs', compact('logs', 'actors'));
    }
}
