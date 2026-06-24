<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            // 'Personal', 'Leader', 'Member'
            $table->enum('role', ['Personal', 'Leader', 'Member'])->default('Personal');
            // Jabatan khusus Leader: 'Manager', 'Team Leader IT', dll.
            $table->string('jabatan')->nullable();
            // FK ke teams (null jika Personal)
            $table->foreignId('team_id')->nullable()->constrained('teams')->nullOnDelete();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
