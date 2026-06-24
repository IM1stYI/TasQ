<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * URUTAN MIGRATION YANG BENAR:
     * 000000 → teams
     * 000001 → users       (FK ke teams)
     * 000002 → categories  ← file ini
     * 000003 → tasks       (FK ke users, teams, categories)
     * 000004 → attachments (FK ke tasks, users)
     *
     * Pastikan nama file ini: 2024_01_01_000002_create_categories_table.php
     * Dan ganti file tasks menjadi: 2024_01_01_000003_create_tasks_table.php
     * Dan file attachments menjadi: 2024_01_01_000004_create_attachments_table.php
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kategori');
            // null = kategori global (semua user), ada nilai = kategori milik tim tertentu
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            // 'tinggi', 'sedang', 'rendah' — prioritas default untuk kategori ini
            $table->enum('prioritas_default', ['tinggi', 'sedang', 'rendah'])->default('sedang');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
