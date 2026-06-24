<?php

// routes/web.php
// ============================================================
// TasQ — Routing Lengkap
// ============================================================

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

// ─── 1. Auth (Guest only) ────────────────────────────────────
Route::middleware('guest')->group(function () {

    // Login
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);

    // Register
    Route::get('/register',  [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Join via invite link (redirect ke register dengan kode pre-filled)
    Route::get('/join/{code}', [AuthController::class, 'joinViaLink'])->name('join');
});

// ─── 2. Logout (Auth required) ───────────────────────────────
Route::middleware('auth')->post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── 3. Authenticated routes ─────────────────────────────────
Route::middleware('auth')->group(function () {

    // Dashboard / Home
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── Tugas (Tasks) ──────────────────────────────────────
    Route::prefix('tasks')->name('tasks.')->group(function () {

        Route::get('/',        [TaskController::class, 'index'])->name('index');
        Route::get('/create',  [TaskController::class, 'create'])->name('create');
        Route::post('/',       [TaskController::class, 'store'])->name('store');
        Route::get('/{task}',  [TaskController::class, 'show'])->name('show');
        Route::delete('/{task}', [TaskController::class, 'destroy'])->name('destroy');

        // Selesaikan / Batalkan tugas
        Route::post('/{task}/complete', [TaskController::class, 'complete'])->name('complete');
        Route::post('/{task}/reopen',   [TaskController::class, 'reopen'])->name('reopen');

        // Lampiran di dalam tugas
        Route::post('/{task}/attachments', [AttachmentController::class, 'store'])
             ->name('attachments.store');
    });

    // ── Hapus lampiran (independent dari task URL) ─────────
    Route::delete('/attachments/{attachment}', [AttachmentController::class, 'destroy'])
         ->name('attachments.destroy');

    // ── Tim ────────────────────────────────────────────────
    Route::prefix('team')->name('team.')->group(function () {

        Route::get('/', [TeamController::class, 'index'])->name('index');

        // Hanya Leader
        Route::post('/regenerate-code',     [TeamController::class, 'regenerateCode'])->name('regenerate');
        Route::delete('/members/{user}',    [TeamController::class, 'removeMember'])->name('remove-member');
    });
});
