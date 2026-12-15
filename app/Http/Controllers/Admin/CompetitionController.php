<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveCompetitionRequest;
use App\Models\Competition;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class CompetitionController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index()
    {
        $lomba = Competition::withCount('registrations')->orderBy('name')->paginate(15);

        return view('pengelola.lomba', compact('lomba'));
    }

    public function store(SaveCompetitionRequest $r)
    {
        return $this->save($r);
    }

    public function update(SaveCompetitionRequest $r, Competition $lomba)
    {
        return $this->save($r, $lomba);
    }

    public function toggle(Request $r, Competition $lomba)
    {
        $lomba->update(['active' => !$lomba->active]);

        $this->activityLogs->record(
            'Mengubah status lomba',
            $lomba,
            $lomba->name . ' — ' . ($lomba->active ? 'Aktif' : 'Nonaktif'),
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Status lomba diperbarui.');
    }

    public function destroy(Request $r, Competition $lomba)
    {
        abort_if($lomba->registrations()->exists(), 422, 'Lomba tidak dapat dihapus karena sudah memiliki pendaftar.');

        $name = $lomba->name;
        $lomba->delete();

        $this->activityLogs->record(
            'Menghapus lomba',
            null,
            $name,
            $r->user()->id,
            $r
        );

        return back()->with('ok', 'Lomba dihapus.');
    }

    private function save(SaveCompetitionRequest $r, ?Competition $lomba = null)
    {
        $data = $r->validated();
        $data['needs_artwork'] = $r->boolean('needs_artwork');
        $data['active'] = $r->boolean('active');

        $saved = Competition::updateOrCreate(['id' => $lomba?->id], $data);

        $this->activityLogs->record(
            $lomba ? 'Memperbarui lomba' : 'Menambah lomba',
            $saved,
            $saved->name,
            $r->user()->id,
            $r
        );

        return back()->with('ok', $lomba ? 'Perubahan data lomba berhasil disimpan.' : 'Lomba baru berhasil ditambahkan.');
    }
}
