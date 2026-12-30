<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCompetitionRequest;
use App\Models\Competition;
use App\Services\ActivityLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller pengelolaan master data cabang perlombaan oleh Admin (CRUD & toggle status aktif).
 */
class CompetitionController extends Controller
{
    public function __construct(private readonly ActivityLogService $activityLogs) {}

    public function index(): View
    {
        $lomba = Competition::withCount('registrations')
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.lomba', compact('lomba'));
    }

    public function create(): View
    {
        return view('admin.lomba-form', ['lomba' => null]);
    }

    public function edit(Competition $lomba): View
    {
        return view('admin.lomba-form', compact('lomba'));
    }

    public function store(SaveCompetitionRequest $request): RedirectResponse
    {
        return $this->saveCompetition($request);
    }

    public function update(SaveCompetitionRequest $request, Competition $lomba): RedirectResponse
    {
        return $this->saveCompetition($request, $lomba);
    }

    public function toggle(Request $request, Competition $lomba): RedirectResponse
    {
        $lomba->update(['active' => ! $lomba->active]);

        $this->activityLogs->record(
            'Mengubah status lomba',
            $lomba,
            $lomba->name.' — '.($lomba->active ? 'Aktif' : 'Nonaktif'),
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Status lomba diperbarui.');
    }

    public function destroy(Request $request, Competition $lomba): RedirectResponse
    {
        abort_if(
            $lomba->registrations()->exists(),
            422,
            'Lomba tidak dapat dihapus karena sudah memiliki pendaftar.'
        );

        $name = $lomba->name;
        $lomba->delete();

        $this->activityLogs->record(
            'Menghapus lomba',
            null,
            $name,
            $request->user()->id,
            $request
        );

        return back()->with('ok', 'Lomba dihapus.');
    }

    /**
     * Simpan lomba baru atau perbarui lomba yang sudah ada, lalu catat ke log aktivitas.
     */
    private function saveCompetition(SaveCompetitionRequest $request, ?Competition $lomba = null): RedirectResponse
    {
        $data = $request->validated();
        $data['needs_artwork'] = $request->boolean('needs_artwork');
        $data['active'] = $request->boolean('active');

        $saved = Competition::updateOrCreate(['id' => $lomba?->id], $data);

        $this->activityLogs->record(
            $lomba ? 'Memperbarui lomba' : 'Menambah lomba',
            $saved,
            $saved->name,
            $request->user()->id,
            $request
        );

        $message = $lomba
            ? 'Perubahan data lomba berhasil disimpan.'
            : 'Lomba baru berhasil ditambahkan.';

        return redirect()->route('pengelola.lomba')->with('ok', $message);
    }
}
