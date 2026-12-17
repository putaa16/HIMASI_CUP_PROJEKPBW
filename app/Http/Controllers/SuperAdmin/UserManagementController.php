<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\SaveUserRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller pengelolaan akun pengguna dan peran sistem oleh Super Admin (CRUD & aktif/nonaktif).
 */
class UserManagementController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(Request $request): View
    {
        $group = (string) $request->query('group', 'all');
        if (! in_array($group, ['all', 'pengurus', 'peserta'], true)) {
            $group = 'all';
        }

        $pengurusUsers = User::withCount('registrations')
            ->where('role', '!=', UserRole::Peserta->value)
            ->orderBy('name')
            ->paginate(15, ['*'], 'pengurus_page')
            ->withQueryString();

        $pesertaUsers = User::withCount('registrations')
            ->where('role', UserRole::Peserta->value)
            ->orderBy('name')
            ->paginate(15, ['*'], 'peserta_page')
            ->withQueryString();

        $roleOptions = UserRole::options();

        return view('superadmin.pengguna', compact('pengurusUsers', 'pesertaUsers', 'roleOptions', 'group'));
    }

    public function store(SaveUserRequest $request): RedirectResponse
    {
        return $this->saveUser($request);
    }

    public function update(SaveUserRequest $request, User $user): RedirectResponse
    {
        return $this->saveUser($request, $user);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        abort_if($user->role === UserRole::SuperAdmin->value, 422, 'Akun Super Admin tidak dapat dinonaktifkan.');

        $user->is_active = ! $user->is_active;
        $user->save();

        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->activityLogs->record(
            $user->is_active ? 'Mengaktifkan pengguna' : 'Menonaktifkan pengguna',
            $user,
            $user->username,
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Status akun pengguna diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($user->role === UserRole::SuperAdmin->value, 422, 'Super Admin utama tidak dapat dihapus.');
        abort_if(
            $user->registrations()->exists(),
            422,
            'Pengguna sudah memiliki data pendaftaran. Nonaktifkan akun sebagai gantinya.'
        );

        $username = $user->username;
        $user->delete();

        $this->activityLogs->record(
            'Menghapus pengguna',
            null,
            $username,
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Pengguna dihapus.');
    }

    /**
     * Simpan akun baru atau perbarui data pengguna yang ada, lalu catat ke log aktivitas.
     */
    private function saveUser(SaveUserRequest $request, ?User $user = null): RedirectResponse
    {
        $data = $request->validated();

        if ($user && $user->id === $request->user()->id && $data['role'] !== UserRole::SuperAdmin->value) {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Super Admin Anda sendiri.']);
        }

        $target = $user ?? new User;
        $target->fill([
            'name' => $data['name'],
            'institution' => $data['institution'] ?? null,
            'phone' => $data['phone'],
            'username' => $data['username'],
        ]);

        if (! empty($data['password'])) {
            $target->password = $data['password'];
        }

        $target->role = $data['role'];
        if (! $target->exists) {
            $target->is_active = true;
        }
        $target->save();

        $this->activityLogs->record(
            $user ? 'Memperbarui pengguna' : 'Menambah pengguna',
            $target,
            $target->username.' ('.$target->role.')',
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Pengguna berhasil disimpan.');
    }
}
