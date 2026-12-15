<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveUserRequest;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserManagementController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index()
    {
        $users = User::withCount('registrations')->orderBy('name')->paginate(20);

        return view('pengelola.pengguna', compact('users'));
    }

    public function store(SaveUserRequest $r)
    {
        return $this->save($r);
    }

    public function update(SaveUserRequest $r, User $user)
    {
        return $this->save($r, $user);
    }

    public function toggle(Request $r, User $user)
    {
        abort_if($user->id === $r->user()->id, 422, 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        abort_if($user->role === UserRole::SuperAdmin->value, 422, 'Akun Super Admin tidak dapat dinonaktifkan.');

        $user->is_active = !$user->is_active;
        $user->save();

        if (!$user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->activityLogs->record(
            $user->is_active ? 'Mengaktifkan pengguna' : 'Menonaktifkan pengguna',
            $user,
            $user->username,
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Status akun pengguna diperbarui.');
    }

    public function destroy(Request $r, User $user)
    {
        abort_if($user->role === UserRole::SuperAdmin->value, 422, 'Super Admin utama tidak dapat dihapus.');
        abort_if($user->registrations()->exists(), 422, 'Pengguna sudah memiliki data pendaftaran. Nonaktifkan akun sebagai gantinya.');

        $username = $user->username;
        $user->delete();

        $this->activityLogs->record(
            'Menghapus pengguna',
            null,
            $username,
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Pengguna dihapus.');
    }

    private function save(SaveUserRequest $r, ?User $user = null)
    {
        $data = $r->validated();

        if ($user && $user->id === $r->user()->id && $data['role'] !== UserRole::SuperAdmin->value) {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Super Admin Anda sendiri.']);
        }

        $target = $user ?? new User();
        $target->fill([
            'name' => $data['name'],
            'institution' => $data['institution'] ?? null,
            'phone' => $data['phone'],
            'username' => $data['username'],
        ]);

        if (!empty($data['password'])) {
            $target->password = $data['password'];
        }

        $target->role = $data['role'];
        if (!$target->exists) {
            $target->is_active = true;
        }
        $target->save();

        $this->activityLogs->record(
            $user ? 'Memperbarui pengguna' : 'Menambah pengguna',
            $target,
            $target->username . ' (' . $target->role . ')',
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Pengguna berhasil disimpan.');
    }
}
