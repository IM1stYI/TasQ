<?php

namespace Database\Seeders;

use App\Models\Attachment;
use App\Models\Category;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ══════════════════════════════════════════════════════
        // BAGIAN 1 — KATEGORI GLOBAL
        // ══════════════════════════════════════════════════════

        $categories = [
            ['nama_kategori' => 'Umum',        'prioritas_default' => 'rendah'],
            ['nama_kategori' => 'Design',       'prioritas_default' => 'sedang'],
            ['nama_kategori' => 'Operasional',  'prioritas_default' => 'sedang'],
            ['nama_kategori' => 'Keuangan',     'prioritas_default' => 'tinggi'],
            ['nama_kategori' => 'Teknis',       'prioritas_default' => 'sedang'],
            ['nama_kategori' => 'Akademik',     'prioritas_default' => 'sedang'],
            ['nama_kategori' => 'Marketing',    'prioritas_default' => 'rendah'],
        ];

        $cats = [];
        foreach ($categories as $c) {
            $cats[$c['nama_kategori']] = Category::create($c);
        }

        // ══════════════════════════════════════════════════════
        // BAGIAN 2 — DATA DEMO (akun yang sudah pasti ada)
        // ══════════════════════════════════════════════════════

        // ── Tim 1: Himtech ────────────────────────────────────
        $teamHimtech = Team::create([
            'nama_team'   => 'Himtech',
            'invite_code' => 'HIMTC-X92K',
            'leader_id'   => 0,
        ]);

        $yazid = User::create([
            'name'     => 'Yazid',
            'email'    => 'yazid@gmail.com',
            'password' => Hash::make('123456'),
            'role'     => 'Leader',
            'jabatan'  => 'Manager',
            'team_id'  => $teamHimtech->id,
        ]);
        $teamHimtech->update(['leader_id' => $yazid->id]);

        $sarah = User::create([
            'name'     => 'Sarah',
            'email'    => 'sarah@gmail.com',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamHimtech->id,
        ]);

        $davin = User::create([
            'name'     => 'Davin',
            'email'    => 'davin@gmail.com',
            'password' => Hash::make('123456'),
            'role'     => 'Personal',
        ]);

        // Tugas tim Himtech — dibuat Leader
        $t1 = Task::create([
            'title'            => 'Cetak Banner Event Tahunan',
            'description'      => 'Desain dan cetak banner untuk acara tahunan divisi marketing.',
            'is_personal'      => false,
            'priority'         => 'tinggi',
            'category_id'      => $cats['Design']->id,
            'kategori'         => 'Design',
            'tgl_tenggat'      => now()->addDays(3)->toDateString(),
            'creator_id'       => $yazid->id,
            'assignee_id'      => $sarah->id,
            'team_id'          => $teamHimtech->id,
            'auto_delete_days' => 7,
        ]);

        Task::create([
            'title'       => 'Evaluasi Proposal Anggaran Q2',
            'description' => 'Review dan evaluasi proposal pengajuan anggaran kuartal dua.',
            'is_personal' => false,
            'priority'    => 'tinggi',
            'category_id' => $cats['Keuangan']->id,
            'kategori'    => 'Keuangan',
            'tgl_tenggat' => now()->subDays(2)->toDateString(), // overdue
            'creator_id'  => $yazid->id,
            'assignee_id' => $yazid->id,
            'team_id'     => $teamHimtech->id,
        ]);

        Task::create([
            'title'       => 'Booking Gedung Rapat Bulanan',
            'description' => 'Hubungi manajemen gedung, konfirmasi tanggal dan biaya sewa.',
            'is_personal' => false,
            'priority'    => 'sedang',
            'category_id' => $cats['Operasional']->id,
            'kategori'    => 'Operasional',
            'tgl_tenggat' => now()->addDays(5)->toDateString(),
            'creator_id'  => $yazid->id,
            'assignee_id' => $sarah->id,
            'team_id'     => $teamHimtech->id,
            'gdrive_url'  => 'https://drive.google.com/file/d/contoh',
        ]);

        // Tugas personal Sarah (Member bisa tambah tugas personal)
        Task::create([
            'title'            => 'Beli ATK Kantor',
            'description'      => 'Beli alat tulis kantor keperluan pribadi.',
            'is_personal'      => true,
            'priority'         => 'rendah',
            'category_id'      => $cats['Umum']->id,
            'kategori'         => 'Umum',
            'tgl_tenggat'      => now()->addDays(1)->toDateString(),
            'creator_id'       => $sarah->id,
            'assignee_id'      => $sarah->id,
            'auto_delete_days' => 3,
        ]);

        // Tugas personal Davin
        Task::create([
            'title'         => 'Revisi Proposal Kuliah',
            'description'   => 'Perbaiki bab metodologi sesuai arahan dosen pembimbing.',
            'is_personal'   => true,
            'priority'      => 'sedang',
            'category_id'   => $cats['Akademik']->id,
            'kategori'      => 'Akademik',
            'tgl_tenggat'   => now()->addDays(4)->toDateString(),
            'creator_id'    => $davin->id,
            'assignee_id'   => $davin->id,
            'classroom_url' => 'https://classroom.google.com/c/contoh',
        ]);

        Task::create([
            'title'       => 'Bayar Tagihan Kost',
            'description' => 'Bayar tagihan kost bulan ini sebelum tanggal 10.',
            'is_personal' => true,
            'priority'    => 'tinggi',
            'category_id' => $cats['Keuangan']->id,
            'kategori'    => 'Keuangan',
            'tgl_tenggat' => now()->subDays(1)->toDateString(), // overdue
            'creator_id'  => $davin->id,
            'assignee_id' => $davin->id,
        ]);

        // Tugas selesai dengan attachment (demo fitur bukti)
        $tSelesai = Task::create([
            'title'            => 'Laporan Mingguan Tim',
            'description'      => 'Buat laporan aktivitas tim minggu ini.',
            'is_personal'      => false,
            'priority'         => 'tinggi',
            'category_id'      => $cats['Operasional']->id,
            'kategori'         => 'Operasional',
            'tgl_tenggat'      => now()->subDay()->toDateString(),
            'creator_id'       => $yazid->id,
            'assignee_id'      => $sarah->id,
            'team_id'          => $teamHimtech->id,
            'status'           => 'selesai',
            'completed_at'     => now()->subHours(3),
            'auto_delete_days' => 7,
        ]);

        Attachment::create([
            'task_id'       => $tSelesai->id,
            'uploader_id'   => $sarah->id,
            'nama_file'     => 'laporan_mingguan.pdf',
            'tipe_file'     => 'file',
            'url_atau_path' => 'attachments/demo/laporan_mingguan.pdf',
            'ukuran_bytes'  => 204800,
        ]);

        // ══════════════════════════════════════════════════════
        // BAGIAN 3 — FAKER (10 user, 3 organisasi)
        // ══════════════════════════════════════════════════════

        // Data nama & jabatan untuk faker yang realistis
        $namaList = [
            'Andi Pratama', 'Budi Santoso', 'Citra Dewi', 'Dian Rahayu',
            'Eko Prasetyo', 'Fina Lestari', 'Gilang Ramadhan', 'Hani Putri',
            'Irfan Hakim', 'Julia Sari',
        ];

        $taskTitles = [
            ['Membuat Desain Poster', 'Design', 'sedang'],
            ['Update Dokumentasi API', 'Teknis', 'sedang'],
            ['Rekap Absensi Bulanan', 'Operasional', 'rendah'],
            ['Survei Kepuasan Anggota', 'Marketing', 'rendah'],
            ['Presentasi Progress Proyek', 'Operasional', 'tinggi'],
            ['Perbaikan Bug Login', 'Teknis', 'tinggi'],
            ['Pembuatan Konten Media Sosial', 'Marketing', 'sedang'],
            ['Laporan Keuangan Bulanan', 'Keuangan', 'tinggi'],
            ['Testing Fitur Baru', 'Teknis', 'sedang'],
            ['Rapat Koordinasi Tim', 'Operasional', 'sedang'],
            ['Review Kode Program', 'Teknis', 'tinggi'],
            ['Pembaruan Data Anggota', 'Operasional', 'rendah'],
        ];

        $jabatanList = ['Team Leader IT', 'Team Leader Marketing', 'Team Leader Operasional', 'Koordinator Proyek', 'Ketua Divisi'];

        // ── Tim 2: BEM Fakultas ───────────────────────────────
        $teamBEM = Team::create([
            'nama_team'   => 'BEM Fakultas',
            'invite_code' => 'BEMFK-7T2X',
            'leader_id'   => 0,
        ]);

        $leaderBEM = User::create([
            'name'     => $namaList[0], // Andi Pratama
            'email'    => 'andi@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Leader',
            'jabatan'  => $jabatanList[0],
            'team_id'  => $teamBEM->id,
        ]);
        $teamBEM->update(['leader_id' => $leaderBEM->id]);

        $memberBEM1 = User::create([
            'name'     => $namaList[1], // Budi Santoso
            'email'    => 'budi@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamBEM->id,
        ]);

        $memberBEM2 = User::create([
            'name'     => $namaList[2], // Citra Dewi
            'email'    => 'citra@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamBEM->id,
        ]);

        // Tugas tim BEM
        foreach (array_slice($taskTitles, 0, 4) as $t) {
            $assignee = rand(0, 1) ? $memberBEM1 : $memberBEM2;
            Task::create([
                'title'       => $t[0],
                'description' => 'Tugas divisi ' . $t[1] . ' untuk tim BEM Fakultas.',
                'is_personal' => false,
                'priority'    => $t[2],
                'category_id' => $cats[$t[1]]->id,
                'kategori'    => $t[1],
                'tgl_tenggat' => now()->addDays(rand(1, 14))->toDateString(),
                'creator_id'  => $leaderBEM->id,
                'assignee_id' => $assignee->id,
                'team_id'     => $teamBEM->id,
            ]);
        }

        // ── Tim 3: Himpunan Mahasiswa Informatika ─────────────
        $teamHMI = Team::create([
            'nama_team'   => 'Himpunan Mahasiswa Informatika',
            'invite_code' => 'HMINF-K83P',
            'leader_id'   => 0,
        ]);

        $leaderHMI = User::create([
            'name'     => $namaList[3], // Dian Rahayu
            'email'    => 'dian@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Leader',
            'jabatan'  => $jabatanList[2],
            'team_id'  => $teamHMI->id,
        ]);
        $teamHMI->update(['leader_id' => $leaderHMI->id]);

        $memberHMI1 = User::create([
            'name'     => $namaList[4], // Eko Prasetyo
            'email'    => 'eko@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamHMI->id,
        ]);

        $memberHMI2 = User::create([
            'name'     => $namaList[5], // Fina Lestari
            'email'    => 'fina@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamHMI->id,
        ]);

        // Tugas tim HMI
        foreach (array_slice($taskTitles, 4, 4) as $t) {
            $assignee = rand(0, 1) ? $memberHMI1 : $memberHMI2;
            Task::create([
                'title'       => $t[0],
                'description' => 'Tugas divisi ' . $t[1] . ' untuk Himpunan Mahasiswa Informatika.',
                'is_personal' => false,
                'priority'    => $t[2],
                'category_id' => $cats[$t[1]]->id,
                'kategori'    => $t[1],
                'tgl_tenggat' => now()->addDays(rand(1, 14))->toDateString(),
                'creator_id'  => $leaderHMI->id,
                'assignee_id' => $assignee->id,
                'team_id'     => $teamHMI->id,
                'auto_delete_days' => rand(0, 1) ? 7 : null,
            ]);
        }

        // ── Tim 4: Komunitas Developer ────────────────────────
        $teamDev = Team::create([
            'nama_team'   => 'Komunitas Developer',
            'invite_code' => 'KOMDEV-9Q1R',
            'leader_id'   => 0,
        ]);

        $leaderDev = User::create([
            'name'     => $namaList[6], // Gilang Ramadhan
            'email'    => 'gilang@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Leader',
            'jabatan'  => $jabatanList[1],
            'team_id'  => $teamDev->id,
        ]);
        $teamDev->update(['leader_id' => $leaderDev->id]);

        $memberDev1 = User::create([
            'name'     => $namaList[7], // Hani Putri
            'email'    => 'hani@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamDev->id,
        ]);

        $memberDev2 = User::create([
            'name'     => $namaList[8], // Irfan Hakim
            'email'    => 'irfan@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Member',
            'team_id'  => $teamDev->id,
        ]);

        // Tugas tim Komunitas Developer
        foreach (array_slice($taskTitles, 8, 4) as $t) {
            $assignee = rand(0, 1) ? $memberDev1 : $memberDev2;
            Task::create([
                'title'       => $t[0],
                'description' => 'Tugas divisi ' . $t[1] . ' untuk Komunitas Developer.',
                'is_personal' => false,
                'priority'    => $t[2],
                'category_id' => $cats[$t[1]]->id,
                'kategori'    => $t[1],
                'tgl_tenggat' => now()->addDays(rand(1, 14))->toDateString(),
                'creator_id'  => $leaderDev->id,
                'assignee_id' => $assignee->id,
                'team_id'     => $teamDev->id,
            ]);
        }

        // ── 1 User Personal dari faker ────────────────────────
        $personalFaker = User::create([
            'name'     => $namaList[9], // Julia Sari
            'email'    => 'julia@tasq.app',
            'password' => Hash::make('123456'),
            'role'     => 'Personal',
        ]);

        Task::create([
            'title'       => 'Belajar Flutter & Laravel',
            'description' => 'Pelajari integrasi Flutter dengan Laravel API menggunakan Sanctum.',
            'is_personal' => true,
            'priority'    => 'tinggi',
            'category_id' => $cats['Teknis']->id,
            'kategori'    => 'Teknis',
            'tgl_tenggat' => now()->addDays(7)->toDateString(),
            'creator_id'  => $personalFaker->id,
            'assignee_id' => $personalFaker->id,
        ]);

        Task::create([
            'title'       => 'Persiapan Ujian Akhir Semester',
            'description' => 'Buat ringkasan materi dari semua mata kuliah semester ini.',
            'is_personal' => true,
            'priority'    => 'tinggi',
            'category_id' => $cats['Akademik']->id,
            'kategori'    => 'Akademik',
            'tgl_tenggat' => now()->addDays(10)->toDateString(),
            'creator_id'  => $personalFaker->id,
            'assignee_id' => $personalFaker->id,
        ]);
    }
}