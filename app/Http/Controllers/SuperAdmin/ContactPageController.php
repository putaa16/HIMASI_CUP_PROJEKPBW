<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateContactPageRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\ContactPageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Controller terpadu pengelolaan pengaturan sistem acara serta halaman publik Contact Person & FAQ oleh Super Admin.
 */
class ContactPageController extends Controller
{
    private const SYSTEM_SETTING_KEYS = ['registration_open', 'deadline', 'event_date', 'whatsapp_group'];

    public function __construct(
        private readonly ContactPageService $contactPage,
        private readonly ActivityLogService $activityLogs,
    ) {}

    public function edit(): View
    {
        $contact = $this->contactPage->load();
        $settings = Setting::getMany(self::SYSTEM_SETTING_KEYS);

        return view('superadmin.kontak', compact('contact', 'settings'));
    }

    public function update(UpdateContactPageRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->contactPage->save($data);

        $updatedSystemSettings = false;
        foreach (self::SYSTEM_SETTING_KEYS as $key) {
            if ($request->has($key)) {
                Setting::setValue($key, $data[$key] ?? null);
                $updatedSystemSettings = true;
            }
        }

        $peopleCount = count(array_filter(
            $data['people'] ?? [],
            fn ($p) => trim((string) ($p['name'] ?? '')) !== '' || trim((string) ($p['phone'] ?? '')) !== ''
        ));
        $faqCount = count(array_filter(
            $data['faqs'] ?? [],
            fn ($f) => trim((string) ($f['question'] ?? '')) !== '' && trim((string) ($f['answer'] ?? '')) !== ''
        ));

        $summary = $updatedSystemSettings
            ? "Jadwal/tautan WA, {$peopleCount} narahubung, dan {$faqCount} FAQ diperbarui."
            : "{$peopleCount} narahubung, {$faqCount} FAQ diperbarui.";

        $this->activityLogs->record(
            'Memperbarui pengaturan acara & halaman kontak',
            null,
            $summary,
            $request->user()->id,
            $request
        );

        return redirect()
            ->route('pengelola.kontak')
            ->with('ok', 'Seluruh pengaturan sistem dan tampilan kontak berhasil disimpan.');
    }
}
