<?php

// routes/api.php
// ============================================================
// TasQ — API Routes untuk Flutter
// Semua response dalam format JSON
// Auth menggunakan Laravel Sanctum (Bearer Token)
// ============================================================

use App\Http\Controllers\Api\AttachmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\TaskController;
use App\Http\Controllers\Api\TeamController;
use Illuminate\Support\Facades\Route;

// ─── 1. Auth (tidak perlu token) ─────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get('/join/{code}', [AuthController::class, 'checkInviteCode']);
});

// ─── 2. Semua route di bawah butuh Bearer Token ───────────────
Route::middleware('auth:sanctum')->group(function () {

    // ── Auth ──────────────────────────────────────────────
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me',      [AuthController::class, 'me']);

    // ── Dashboard ─────────────────────────────────────────
    Route::get('/dashboard', [TaskController::class, 'dashboard']);

    // ── Tasks ─────────────────────────────────────────────
    Route::apiResource('tasks', TaskController::class);
    Route::post('/tasks/{task}/complete', [TaskController::class, 'complete']);
    Route::post('/tasks/{task}/reopen',   [TaskController::class, 'reopen']);

    // ── Attachments ───────────────────────────────────────
    Route::post('/tasks/{task}/attachments',    [AttachmentController::class, 'store']);
    Route::delete('/attachments/{attachment}',  [AttachmentController::class, 'destroy']);

    // ── Team ──────────────────────────────────────────────
    Route::get('/team',                         [TeamController::class, 'index']);
    Route::post('/team/regenerate-code',        [TeamController::class, 'regenerateCode']);
    Route::delete('/team/members/{user}',       [TeamController::class, 'removeMember']);
});