<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Mengelola konten terstruktur halaman publik Contact Person (sekretariat, email,
 * daftar narahubung panitia, FAQ, dan kartu CTA) melalui tabel `settings`.
 */
class ContactPageService
{
    public const SETTING_KEY = 'contact_page';

    /**
     * Ambil seluruh data halaman Contact Person dengan fallback otomatis dari setting lama (`contacts`).
     *
     * @return array{
     *   intro: string,
     *   location: string,
     *   email: string,
     *   people: list<array{role: string, name: string, phone: string, wa_url: ?string}>,
     *   faqs: list<array{question: string, answer: string}>,
     *   cta_title: string,
     *   cta_description: string,
     * }
     */
    public function load(): array
    {
        $defaults = $this->defaultsFromLegacyContacts(Setting::getValue('contacts'));
        $rawJson = Setting::getValue(self::SETTING_KEY);

        if (! $rawJson) {
            return $this->hydrateWhatsappLinks($defaults);
        }

        $decoded = json_decode($rawJson, true);
        if (! is_array($decoded)) {
            return $this->hydrateWhatsappLinks($defaults);
        }

        $data = [
            'intro' => (string) ($decoded['intro'] ?? $defaults['intro']),
            'location' => (string) ($decoded['location'] ?? ''),
            'email' => (string) ($decoded['email'] ?? ''),
            'people' => is_array($decoded['people'] ?? null) ? array_values($decoded['people']) : $defaults['people'],
            'faqs' => is_array($decoded['faqs'] ?? null) ? array_values($decoded['faqs']) : $defaults['faqs'],
            'cta_title' => (string) ($decoded['cta_title'] ?? $defaults['cta_title']),
            'cta_description' => (string) ($decoded['cta_description'] ?? $defaults['cta_description']),
        ];

        return $this->hydrateWhatsappLinks($data);
    }

    /**
     * Simpan konten terstruktur ke `settings.contact_page` sekaligus menyinkronkan ringkasan ke `settings.contacts`.
     */
    public function save(array $validated): void
    {
        $people = [];
        foreach (($validated['people'] ?? []) as $row) {
            $role = trim((string) ($row['role'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            if ($name === '' && $phone === '') {
                continue;
            }
            $people[] = [
                'role' => $role !== '' ? $role : 'Narahubung Panitia',
                'name' => $name !== '' ? $name : 'Panitia HIMASI-Cup',
                'phone' => $phone,
            ];
        }

        $faqs = [];
        foreach (($validated['faqs'] ?? []) as $row) {
            $q = trim((string) ($row['question'] ?? ''));
            $a = trim((string) ($row['answer'] ?? ''));
            if ($q === '' || $a === '') {
                continue;
            }
            $faqs[] = [
                'question' => $q,
                'answer' => $a,
            ];
        }

        $payload = [
            'intro' => trim((string) ($validated['intro'] ?? '')),
            'location' => trim((string) ($validated['location'] ?? '')),
            'email' => trim((string) ($validated['email'] ?? '')),
            'people' => $people,
            'faqs' => $faqs,
            'cta_title' => trim((string) ($validated['cta_title'] ?? '')),
            'cta_description' => trim((string) ($validated['cta_description'] ?? '')),
        ];

        Setting::setValue(self::SETTING_KEY, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Sinkronisasi ke key lama `contacts` agar tampilan teks ringkas tetap konsisten
        $summaryLines = [];
        if ($payload['location'] !== '') {
            $summaryLines[] = $payload['location'];
        }
        foreach ($people as $person) {
            $summaryLines[] = $person['role'].': '.$person['name'].($person['phone'] !== '' ? ' ('.$person['phone'].')' : '');
        }
        if ($payload['email'] !== '') {
            $summaryLines[] = 'Email: '.$payload['email'];
        }
        Setting::setValue('contacts', implode("\n", $summaryLines));
    }

    private function hydrateWhatsappLinks(array $data): array
    {
        $data['people'] = array_map(function (array $person): array {
            $phone = trim((string) ($person['phone'] ?? ''));
            $digits = preg_replace('/\D+/', '', $phone) ?? '';
            if (str_starts_with($digits, '0')) {
                $waDigits = '62'.substr($digits, 1);
            } else {
                $waDigits = $digits;
            }

            return [
                'role' => (string) ($person['role'] ?? 'Narahubung Panitia'),
                'name' => (string) ($person['name'] ?? 'Panitia HIMASI-Cup'),
                'phone' => $phone,
                'wa_url' => $waDigits !== ''
                    ? 'https://wa.me/'.$waDigits.'?text='.rawurlencode('Halo Panitia HIMASI-Cup, saya ingin bertanya mengenai perlombaan.')
                    : null,
            ];
        }, $data['people']);

        return $data;
    }

    private function defaultsFromLegacyContacts(?string $legacyText): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $legacyText) ?: [])));
        $location = '';
        $email = '';
        $people = [];

        foreach ($lines as $line) {
            if (preg_match('/([a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,})/', $line, $emailMatch)) {
                $email = $emailMatch[1];
            } elseif (preg_match('/(\+62|62|0)[0-9\-\s]{8,16}/', $line, $phoneMatch)) {
                $rawPhone = trim($phoneMatch[0]);
                $cleanLine = trim(str_replace(['('.$rawPhone.')', $rawPhone], '', $line));
                if (str_contains($cleanLine, ':')) {
                    [$role, $person] = array_map('trim', explode(':', $cleanLine, 2));
                } else {
                    $role = 'Narahubung Panitia';
                    $person = $cleanLine ?: 'Panitia HIMASI-Cup';
                }
                $people[] = [
                    'role' => $role ?: 'Narahubung Panitia',
                    'name' => $person ?: 'Panitia HIMASI-Cup',
                    'phone' => $rawPhone,
                ];
            } elseif ($location === '') {
                $location = $line;
            }
        }

        return [
            'intro' => 'Tim panitia HIMASI-Cup siap membantu kendala pendaftaran, verifikasi berkas, maupun konfirmasi pembayaran.',
            'location' => $location,
            'email' => $email,
            'people' => $people,
            'faqs' => [
                [
                    'question' => 'Bagaimana alur pendaftaran lomba?',
                    'answer' => 'Buat akun peserta, pilih kategori lomba yang aktif, lengkapi data anggota & unggah berkas KTM/karya, lalu selesaikan pembayaran secara daring.',
                ],
                [
                    'question' => 'Bagaimana jika pembayaran gagal atau kedaluwarsa?',
                    'answer' => 'Buka halaman Riwayat Pendaftaran lalu klik Bayar Ulang pada tagihan terkait untuk menerbitkan tagihan baru secara otomatis.',
                ],
                [
                    'question' => 'Apa yang harus dilakukan jika berkas ditolak?',
                    'answer' => 'Periksa catatan penolakan dari panitia di halaman Detail & Tagihan, lalu gunakan formulir Unggah Ulang Berkas untuk mengirim berkas perbaikan.',
                ],
                [
                    'question' => 'Di mana tautan grup WhatsApp peserta?',
                    'answer' => 'Tautan grup WhatsApp resmi cabang lomba akan muncul otomatis di halaman Detail & Tagihan segera setelah status pembayaran Anda dinyatakan Lunas.',
                ],
            ],
            'cta_title' => 'Siap mendaftar lomba?',
            'cta_description' => 'Jelajahi kategori perlombaan yang tersedia atau pantau status pendaftaran Anda.',
        ];
    }
}
