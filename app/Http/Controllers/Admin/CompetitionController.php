<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCompetitionRequest;
use App\Models\Competition;
use App\Models\Setting;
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

    public function index(Request $request): View
    {
        $view = (string) $request->query('view', 'active');
        if (! in_array($view, ['active', 'archived'], true)) {
            $view = 'active';
        }

        $query = $view === 'archived'
            ? Competition::onlyTrashed()
            : Competition::query();

        $lomba = $query->withCount('registrations')
            ->withOccupiedQuotaCount()
            ->orderByRaw('CASE WHEN quota IS NOT NULL AND occupied_quota_count >= quota THEN 1 ELSE 0 END')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $activeCount = Competition::count();
        $archivedCount = Competition::onlyTrashed()->count();
        $globalSchedule = Setting::getMany(['registration_open', 'deadline', 'event_date']);

        return view('admin.lomba', compact(
            'lomba',
            'globalSchedule',
            'view',
            'activeCount',
            'archivedCount'
        ));
    }

    public function create(): View
    {
        $globalSchedule = Setting::getMany(['registration_open', 'deadline', 'event_date']);

        return view('admin.lomba-form', ['lomba' => null, 'globalSchedule' => $globalSchedule]);
    }

    public function edit(Competition $lomba): View
    {
        $globalSchedule = Setting::getMany(['registration_open', 'deadline', 'event_date']);

        return view('admin.lomba-form', compact('lomba', 'globalSchedule'));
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
        $name = $lomba->name;
        $hasRegistrations = $lomba->registrations()->exists();

        if ($hasRegistrations) {
            $lomba->update(['active' => false]);
            $lomba->delete();

            $this->activityLogs->record(
                'Mengarsipkan lomba',
                $lomba,
                $name.' (riwayat pendaftar & pembayaran dipertahankan)',
                $request->user()->id,
                $request
            );

            return back()->with(
                'ok',
                "Lomba {$name} dihapus dari daftar aktif dan dipindahkan ke Arsip (riwayat pendaftar & pembayaran tetap aman)."
            );
        }

        $lomba->forceDelete();

        $this->activityLogs->record(
            'Menghapus lomba',
            null,
            $name,
            $request->user()->id,
            $request
        );

        return back()->with('ok', "Lomba {$name} berhasil dihapus permanen.");
    }

    public function restore(Request $request, int $lomba): RedirectResponse
    {
        $archived = Competition::onlyTrashed()->findOrFail($lomba);
        $archived->restore();
        $archived->update(['active' => false]);

        $this->activityLogs->record(
            'Memulihkan lomba dari arsip',
            $archived,
            $archived->name,
            $request->user()->id,
            $request
        );

        return redirect()
            ->route('pengelola.lomba')
            ->with('ok', "Lomba {$archived->name} berhasil dipulihkan (status Nonaktif).");
    }

    /**
     * Simpan lomba baru atau perbarui lomba yang sudah ada, lalu catat ke log aktivitas.
     */
    private function saveCompetition(SaveCompetitionRequest $request, ?Competition $lomba = null): RedirectResponse
    {
        $data = $request->validated();
        unset($data['fee_type']);
        $data['registration_start'] = null;
        $data['registration_end'] = null;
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
