<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\{ActivityLog, PasswordResetRequest, Registration, User};
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index()
    {
        $counts = [
            'pengguna' => User::count(),
            'peserta' => User::where('role', UserRole::Peserta->value)->count(),
            'pendaftar' => Registration::count(),
            'permohonan_reset' => PasswordResetRequest::where('status', 'pending')->count(),
        ];

        $users = User::latest()->paginate(15);
        $logs = ActivityLog::with('user')->latest()->limit(10)->get();

        return view('pengelola.superadmin', compact('counts', 'users', 'logs'));
    }

    public function updateSettings(UpdateSettingsRequest $r)
    {
        foreach ($r->validated() as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value]);
        }

        $this->activityLogs->record(
            'Memperbarui pengaturan acara',
            null,
            'Tanggal, batas pendaftaran, kontak, dan tautan grup WA.',
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Pengaturan acara disimpan.');
    }

    public function logs(Request $r)
    {
        $query = ActivityLog::with('user');

        if ($r->filled('q')) {
            $term = trim((string) $r->query('q'));
            $query->where(function ($sub) use ($term) {
                $sub->where('action', 'like', '%' . $term . '%')
                    ->orWhere('description', 'like', '%' . $term . '%')
                    ->orWhere('ip_address', 'like', '%' . $term . '%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%' . $term . '%')
                        ->orWhere('username', 'like', '%' . $term . '%'));
            });
        }

        if ($r->filled('user_id')) {
            $query->where('user_id', (int) $r->query('user_id'));
        }

        if ($r->filled('from')) {
            $query->whereDate('created_at', '>=', (string) $r->query('from'));
        }

        if ($r->filled('to')) {
            $query->whereDate('created_at', '<=', (string) $r->query('to'));
        }

        $logs = $query->latest('id')->paginate(20)->withQueryString();
        $actors = User::orderBy('name')->get(['id', 'name', 'username', 'role']);

        return view('pengelola.logs', compact('logs', 'actors'));
    }
}
