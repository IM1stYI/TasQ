<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('nama_team');
            // Kode invite unik 10 karakter, dibuat saat Leader register
            $table->string('invite_code', 12)->unique();
            // FK ke user yang menjadi Leader tim ini
            $table->unsignedBigInteger('leader_id');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
