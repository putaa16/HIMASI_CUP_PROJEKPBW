<?php

namespace Tests\Feature;

use App\Enums\FileVerificationStatus;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Competition;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class UiAndBugFixesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_auth_pages_have_explicit_autocomplete_and_password_toggle(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('data-password-toggle="password"', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-prevent-prefill="1"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="tel"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false);
    }

    public function test_registration_requires_a_valid_unique_email_and_displays_email_errors(): void
    {
        $attributes = [
            'name' => 'Peserta Uji Email',
            'phone' => '0812' . random_int(10000000, 99999999),
            'username' => 'email_' . Str::lower(Str::random(8)),
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ];

        $this->from(route('register'))
            ->post(route('register'), $attributes)
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email' => 'Alamat email wajib diisi.']);

        $this->get(route('register'))->assertSee('Alamat email wajib diisi.');

        $this->from(route('register'))
            ->post(route('register'), $attributes + ['email' => 'bukan-email'])
            ->assertSessionHasErrors(['email' => 'Masukkan alamat email dengan format yang valid.']);

        User::create([
            'name' => 'Pemilik Email',
            'email' => 'terpakai@example.com',
            'phone' => '62812' . random_int(10000000, 99999999),
            'username' => 'pemilik_' . Str::lower(Str::random(8)),
            'password' => 'Rahasia123',
        ]);

        $this->from(route('register'))
            ->post(route('register'), $attributes + ['email' => 'terpakai@example.com'])
            ->assertSessionHasErrors(['email' => 'Alamat email ini sudah terdaftar pada akun lain.']);
    }

    public function test_password_validation_returns_professional_indonesian_messages(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [
                'name' => 'Peserta Uji Pesan',
                'email' => 'uji.pwd1.'.Str::lower(Str::random(5)).'@example.com',
                'phone' => '0812' . random_int(10000000, 99999999),
                'username' => 'uji_pwd_' . Str::lower(Str::random(5)),
                'password' => 'abcdefgh',
                'password_confirmation' => 'abcdefgh',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi harus mengandung minimal satu angka (0–9).',
            ]);

        $this->from(route('register'))
            ->post(route('register'), [
                'name' => 'Peserta Uji Pesan 2',
                'email' => 'uji.pwd2.'.Str::lower(Str::random(5)).'@example.com',
                'phone' => '0813' . random_int(10000000, 99999999),
                'username' => 'uji_pwd2_' . Str::lower(Str::random(5)),
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors([
                'password' => 'Kata sandi harus mengandung minimal satu huruf (A–Z atau a–z).',
            ]);
    }

    public function test_admin_verification_shows_single_update_button_after_decision(): void
    {
        $admin = $this->makeUser(UserRole::Admin->value);
        $pesertaPending = $this->makeUser(UserRole::Peserta->value, 'Peserta Menunggu');
        $pesertaApproved = $this->makeUser(UserRole::Peserta->value, 'Peserta Disetujui');
        $comp = Competition::firstOrFail();

        Registration::create([
            'user_id' => $pesertaPending->id,
            'competition_id' => $comp->id,
            'file_status' => FileVerificationStatus::Menunggu->value,
        ]);

        Registration::create([
            'user_id' => $pesertaApproved->id,
            'competition_id' => $comp->id,
            'file_status' => FileVerificationStatus::Disetujui->value,
        ]);

        $this->actingAs($admin)
            ->get(route('pengelola.pendaftar', ['status' => 'disetujui']))
            ->assertOk()
            ->assertSee('verify-update-details')
            ->assertSee('Update');

        $this->actingAs($admin)
            ->get(route('pengelola.pendaftar', ['status' => 'menunggu']))
            ->assertOk()
            ->assertDontSee('verify-update-details');
    }

    public function test_superadmin_users_and_logs_separate_pengurus_and_peserta_and_remove_instansi(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value, 'Super Admin Uji');
        $bendahara = $this->makeUser(UserRole::Bendahara->value, 'Bendahara Pengurus Uji');
        $peserta = $this->makeUser(UserRole::Peserta->value, 'AAA Peserta Biasa Uji');

        ActivityLog::create([
            'user_id' => $bendahara->id,
            'action' => 'Aksi Khusus Pengurus',
            'description' => 'Audit Bendahara',
        ]);
        ActivityLog::create([
            'user_id' => $peserta->id,
            'action' => 'Aksi Khusus Peserta',
            'description' => 'Audit Peserta',
        ]);

        // Halaman pengguna: Instansi/Prodi hilang, Pengurus & Peserta terpisah, tombol sidebar toggle ada
        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna'))
            ->assertOk()
            ->assertDontSee('Instansi / Prodi')
            ->assertSee('Daftar Pengurus')
            ->assertSee('Daftar Peserta')
            ->assertSee('data-sidebar-toggle="1"', false);

        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna', ['group' => 'pengurus']))
            ->assertOk()
            ->assertSee('Daftar Pengurus')
            ->assertSee('Bendahara Pengurus Uji')
            ->assertDontSee('Daftar Peserta');

        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna', ['group' => 'peserta']))
            ->assertOk()
            ->assertSee('Daftar Peserta')
            ->assertSee('AAA Peserta Biasa Uji')
            ->assertDontSee('Daftar Pengurus');

        // Halaman log aktivitas: Pengurus & Peserta terpisah
        $this->actingAs($superAdmin)
            ->get(route('pengelola.logs', ['group' => 'pengurus']))
            ->assertOk()
            ->assertSee('Log Aktivitas Pengurus')
            ->assertSee('Aksi Khusus Pengurus')
            ->assertDontSee('Aksi Khusus Peserta');

        $this->actingAs($superAdmin)
            ->get(route('pengelola.logs', ['group' => 'peserta']))
            ->assertOk()
            ->assertSee('Log Aktivitas Peserta')
            ->assertSee('Aksi Khusus Peserta')
            ->assertDontSee('Aksi Khusus Pengurus');
    }

    private function makeUser(string $role, ?string $name = null): User
    {
        $user = new User;
        $user->fill([
            'name' => $name ?? ('User ' . $role . ' ' . Str::random(4)),
            'phone' => '62816' . random_int(10000000, 99999999),
            'username' => 'ui_' . Str::lower(Str::random(8)),
            'password' => 'Password123',
        ]);
        $user->role = $role;
        $user->is_active = true;
        $user->save();

        return $user;
    }

    public function test_floating_toast_on_login_and_crud_and_confirm_dialogs_and_password_strength(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value, 'Super Toast');

        // 1. Login menghasilkan flash notifikasi yang dirender sebagai floating toast (bukan .notice.success bar)
        $loginRes = $this->followingRedirects()->post('/login', [
            'username' => $superAdmin->username,
            'password' => 'Password123',
        ]);
        $loginRes->assertOk()
            ->assertSee('id="toast-container"', false)
            ->assertSee('class="toast toast-success"', false)
            ->assertSee('Login berhasil. Selamat datang kembali, Super Toast!')
            ->assertDontSee('class="notice success"', false);

        // 2. Register memiliki password strength meter & atribut validasi form (pattern + data-match)
        auth()->logout();
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('data-password-strength="1"', false)
            ->assertSee('data-match="password"', false)
            ->assertSee('pattern="(?=.*[A-Za-z])(?=.*\d).{8,}"', false);

        // 3. Konfirmasi modal (data-confirm) terpasang pada logout dan aksi penting admin/superadmin
        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna'))
            ->assertOk()
            ->assertSee('id="confirm-modal"', false)
            ->assertSee('data-confirm-title="Konfirmasi Keluar"', false)
            ->assertSee('data-password-strength="1"', false);

        $this->actingAs($superAdmin)
            ->get(route('pengelola.lomba'))
            ->assertOk()
            ->assertSee(route('pengelola.lomba.create'))
            ->assertSee('Tambah Lomba')
            ->assertSee('data-confirm-title="Konfirmasi Status Lomba"', false);

        // 4. Halaman terpisah Tambah & Edit Lomba serta Modal Tambah & Edit Pengguna
        $comp = Competition::firstOrFail();
        $this->actingAs($superAdmin)
            ->get(route('pengelola.lomba.create'))
            ->assertOk()
            ->assertSee('Tambah Cabang Lomba');

        $this->actingAs($superAdmin)
            ->get(route('pengelola.lomba.edit', $comp))
            ->assertOk()
            ->assertSee('Edit Cabang Lomba')
            ->assertSee($comp->name);

        $this->actingAs($superAdmin)
            ->get(route('pengelola.pengguna'))
            ->assertOk()
            ->assertSee('data-open-modal="modal-add-user"', false)
            ->assertSee('id="modal-add-user"', false)
            ->assertSee('id="modal-edit-user"', false);

        // 5. Halaman Contact Person terstruktur dengan tombol WhatsApp & FAQ
        $this->get(route('kontak'))
            ->assertOk()
            ->assertSee('Hubungi Panitia Resmi')
            ->assertSee('Pertanyaan Umum (FAQ)');
    }

    public function test_superadmin_can_manage_contact_person_and_faq_page(): void
    {
        $superAdmin = $this->makeUser(UserRole::SuperAdmin->value, 'Super Kontak');
        $admin = $this->makeUser(UserRole::Admin->value, 'Admin Non Super');

        // Hanya super admin yang boleh mengelola halaman kontak
        $this->actingAs($admin)->get(route('pengelola.kontak'))->assertForbidden();

        // Super admin membuka halaman Kelola Pengaturan terpadu
        $this->actingAs($superAdmin)
            ->get(route('pengelola.kontak'))
            ->assertOk()
            ->assertSee('Kelola Pengaturan')
            ->assertSee('Jadwal Acara &amp; Grup WhatsApp Global', false)
            ->assertSee('data-repeater-label="Narahubung"', false)
            ->assertSee('data-repeater-label="FAQ"', false)
            ->assertSee('+ Tambah Narahubung')
            ->assertSee('+ Tambah FAQ');

        // Validasi CP & FAQ: nomor WA tidak valid dan pasangan FAQ tidak lengkap harus ditolak
        $this->actingAs($superAdmin)
            ->from(route('pengelola.kontak'))
            ->put(route('pengelola.kontak.update'), [
                'people' => [
                    ['role' => 'Humas', 'name' => 'Raka', 'phone' => '021-555-1234'],
                ],
                'faqs' => [
                    ['question' => 'Bagaimana cara daftar?', 'answer' => ''],
                ],
            ])
            ->assertRedirect(route('pengelola.kontak'))
            ->assertSessionHasErrors([
                'people.0.phone' => 'Nomor WhatsApp narahubung tidak valid (contoh: 0812-9000-1001).',
                'faqs.0.answer' => 'Jawaban FAQ wajib diisi.',
            ]);

        // Super admin memperbarui pengaturan acara + konten kontak & FAQ sekaligus
        $this->actingAs($superAdmin)
            ->put(route('pengelola.kontak.update'), [
                'event_date' => '2027-02-15',
                'deadline' => '2027-02-05',
                'whatsapp_group' => 'https://chat.whatsapp.com/HIMASICupTerpadu',
                'intro' => 'Hubungi panitia resmi HIMASI-Cup kapan saja.',
                'location' => 'Gedung Lab Sistem Informasi Lt. 3',
                'email' => 'panitia@himasicup.id',
                'people' => [
                    ['role' => 'Koordinator Acara', 'name' => 'Alya Putri', 'phone' => '0812-1111-2222'],
                    ['role' => 'Bendahara', 'name' => 'Bagas Ramadhan', 'phone' => '0813-3333-4444'],
                ],
                'faqs' => [
                    ['question' => 'Apakah lomba dibuka untuk umum?', 'answer' => 'Terbuka untuk seluruh mahasiswa aktif.'],
                ],
                'cta_title' => 'Yuk ikutan HIMASI-Cup!',
                'cta_description' => 'Segera pilih cabang lomba favoritmu.',
            ])
            ->assertRedirect(route('pengelola.kontak'))
            ->assertSessionHas('ok');

        $this->assertDatabaseHas('settings', ['key' => 'event_date', 'value' => '2027-02-15']);
        $this->assertDatabaseHas('settings', ['key' => 'deadline', 'value' => '2027-02-05']);
        $this->assertDatabaseHas('settings', ['key' => 'whatsapp_group', 'value' => 'https://chat.whatsapp.com/HIMASICupTerpadu']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'Memperbarui pengaturan acara & halaman kontak',
        ]);

        // Dashboard Pengawasan menampilkan ringkasan pengaturan (tanpa form duplikat)
        $this->actingAs($superAdmin)
            ->get(route('dashboard.superadmin'))
            ->assertOk()
            ->assertSee('Ringkasan pengaturan acara')
            ->assertSee('2 narahubung')
            ->assertSee('1 FAQ')
            ->assertDontSee('Kontak panitia (ringkasan)');

        // Perubahan langsung tampil pada halaman publik /kontak
        $this->get(route('kontak'))
            ->assertOk()
            ->assertSee('Hubungi panitia resmi HIMASI-Cup kapan saja.')
            ->assertSee('Gedung Lab Sistem Informasi Lt. 3')
            ->assertSee('panitia@himasicup.id')
            ->assertSee('Alya Putri')
            ->assertSee('https://wa.me/6281211112222', false)
            ->assertSee('Bagas Ramadhan')
            ->assertSee('Apakah lomba dibuka untuk umum?')
            ->assertSee('Terbuka untuk seluruh mahasiswa aktif.')
            ->assertSee('Yuk ikutan HIMASI-Cup!');
    }
}
