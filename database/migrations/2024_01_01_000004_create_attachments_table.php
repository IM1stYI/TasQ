<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('uploader_id')->constrained('users')->cascadeOnDelete();
            $table->string('nama_file');
            // 'gambar', 'video', 'file', 'link'
            $table->enum('tipe_file', ['gambar', 'video', 'file', 'link']);
            // Path storage (untuk file fisik) atau URL (untuk link)
            $table->string('url_atau_path');
            // Ukuran file dalam bytes (null untuk link)
            $table->unsignedBigInteger('ukuran_bytes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
