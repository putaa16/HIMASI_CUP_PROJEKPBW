<?php

namespace Database\Seeders;

use App\Models\Competition;
use Illuminate\Database\Seeder;

class CompetitionSeeder extends Seeder
{
    public function run(): void
    {
        $competitions = [
            [
                'slug' => 'futsal',
                'name' => 'Futsal',
                'description' => 'Turnamen futsal antar tim mahasiswa dengan sistem gugur.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupFutsal',
                'min_members' => 10,
                'max_members' => 12,
                'fee' => 150000,
                'quota' => 16,
                'needs_artwork' => false,
                'active' => true,
                'rules' => "1. Peserta merupakan mahasiswa aktif dengan melampirkan KTM.\n2. Setiap tim terdiri dari 10 hingga 12 pemain (5 inti + cadangan).\n3. Sistem gugur dengan durasi 2x15 menit kotor.\n4. Wajib menggunakan jersey bernomor punggung dan sepatu futsal.",
            ],
            [
                'slug' => 'mobile-legends',
                'name' => 'Mobile Legends',
                'description' => 'Kompetisi e-sport Mobile Legends: Bang Bang 5v5 Draft Pick.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupMobileLegends',
                'min_members' => 6,
                'max_members' => 6,
                'fee' => 60000,
                'quota' => 32,
                'needs_artwork' => false,
                'active' => true,
                'rules' => "1. Setiap tim wajib mendaftarkan 6 pemain (5 inti + 1 cadangan).\n2. Mode pertandingan Custom Draft Pick 5v5.\n3. Babak penyisihan BO1, semifinal dan final BO3.\n4. Dilarang menggunakan cheat, bug abuse, atau toxic chat.",
            ],
            [
                'slug' => 'badminton-tunggal',
                'name' => 'Badminton Tunggal',
                'description' => 'Pertandingan bulutangkis perseorangan sistem rally point 21.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupBadminton',
                'min_members' => 1,
                'max_members' => 1,
                'fee' => 30000,
                'quota' => 32,
                'needs_artwork' => false,
                'active' => true,
                'rules' => "1. Kategori perseorangan (putra/putri).\n2. Sistem rally point 21 poin, best of 3 games.\n3. Peserta membawa raket pribadi; shuttlecock disediakan panitia.\n4. Hadir 15 menit sebelum jadwal pertandingan.",
            ],
            [
                'slug' => 'badminton-ganda',
                'name' => 'Badminton Ganda',
                'description' => 'Pertandingan bulutangkis ganda putra/putri antar mahasiswa.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupBadminton',
                'min_members' => 2,
                'max_members' => 2,
                'fee' => 50000,
                'quota' => 24,
                'needs_artwork' => false,
                'active' => true,
                'rules' => "1. Setiap tim terdiri dari 2 pemain dari instansi/kampus yang sama.\n2. Sistem rally point 21 poin, best of 3 games.\n3. Pergantian pasangan tidak diperbolehkan setelah verifikasi berkas.\n4. Keputusan wasit bersifat mutlak.",
            ],
            [
                'slug' => 'catur',
                'name' => 'Catur',
                'description' => 'Lomba catur cepat sistem Swiss 5 babak mengacu aturan FIDE.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupCatur',
                'min_members' => 1,
                'max_members' => 1,
                'fee' => 20000,
                'quota' => 40,
                'needs_artwork' => false,
                'active' => true,
                'rules' => "1. Menggunakan sistem Swiss 5 babak (catur cepat 15 menit + 5 detik increment).\n2. Mengacu pada peraturan FIDE terbaru.\n3. Papan dan jam catur disediakan panitia.\n4. Dilarang menggunakan perangkat elektronik selama pertandingan.",
            ],
            [
                'slug' => 'desain',
                'name' => 'Desain',
                'description' => 'Lomba desain poster digital bertema inovasi generasi berprestasi.',
                'whatsapp_group_link' => 'https://chat.whatsapp.com/HimasiCupDesain',
                'min_members' => 1,
                'max_members' => 1,
                'fee' => 25000,
                'quota' => 50,
                'needs_artwork' => true,
                'active' => true,
                'rules' => "1. Tema poster: 'Inovasi Digital untuk Generasi Berprestasi'.\n2. Karya orisinal, belum pernah dipublikasikan atau dilombakan.\n3. Format berkas PNG/JPG/PDF ukuran A3 (maksimal 10 MB).\n4. Karya yang melanggar hak cipta akan didiskualifikasi.",
            ],
        ];

        foreach ($competitions as $data) {
            Competition::updateOrCreate(
                ['slug' => $data['slug']],
                $data
            );
        }
    }
}
