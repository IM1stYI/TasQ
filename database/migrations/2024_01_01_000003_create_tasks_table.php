<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RENAME file ini menjadi: 2024_01_01_000003_create_tasks_table.php
     * (dari yang sebelumnya 000002, karena categories sekarang di 000002)
     */
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_personal')->default(false);
            $table->enum('priority', ['tinggi', 'sedang', 'rendah'])->default('sedang');

            // FK ke tabel categories (nullable agar tidak wajib)
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            // Fallback string kategori jika tidak pakai FK
            $table->string('kategori')->default('Umum');

            $table->enum('status', ['belum_selesai', 'selesai'])->default('belum_selesai');
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_tenggat');
            $table->foreignId('creator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('assignee_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedTinyInteger('auto_delete_days')->nullable();
            $table->string('gdrive_url')->nullable();
            $table->string('classroom_url')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};

// https://laravel.com/docs/8.x/migrations