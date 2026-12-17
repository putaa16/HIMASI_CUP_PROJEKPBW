<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateContactPageRequest;
use App\Services\ActivityLogService;
use App\Services\ContactPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Controller pengelolaan tampilan halaman publik Contact Person & FAQ oleh Super Admin.
 */
class ContactPageController extends Controller
{
    public function __construct(
        private readonly ContactPageService $contactPage,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function edit(): View
    {
        $contact = $this->contactPage->load();

        return view('superadmin.kontak', compact('contact'));
    }

    public function update(UpdateContactPageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->contactPage->save($data);

        $peopleCount = count(array_filter(
            $data['people'] ?? [],
            fn ($p) => trim((string) ($p['name'] ?? '')) !== '' || trim((string) ($p['phone'] ?? '')) !== ''
        ));
        $faqCount = count(array_filter(
            $data['faqs'] ?? [],
            fn ($f) => trim((string) ($f['question'] ?? '')) !== '' && trim((string) ($f['answer'] ?? '')) !== ''
        ));

        $this->activityLogs->record(
            'Memperbarui halaman Contact Person & FAQ',
            null,
            "{$peopleCount} narahubung, {$faqCount} FAQ diperbarui.",
            $request->user()->id,
            $request
        );

        return redirect()
            ->route('pengelola.kontak')
            ->with('ok', 'Tampilan halaman Contact Person & FAQ berhasil diperbarui.');
    }
}
