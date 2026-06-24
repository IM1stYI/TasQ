<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ─── Register ────────────────────────────────────────────

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name'        => 'required|string|max:100',
            'email'       => 'required|email|unique:users,email',
            'password'    => 'required|min:6|confirmed',
            'tipe'        => 'required|in:personal,leader,member',
            // Leader wajib isi ini
            'nama_team'   => 'required_if:tipe,leader|string|max:100',
            'jabatan'     => 'required_if:tipe,leader|string|max:100',
            // Member wajib isi kode invite
            'invite_code' => 'required_if:tipe,member|string',
        ]);

        $tipe = $request->tipe;

        if ($tipe === 'leader') {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Leader',
                'jabatan'  => $request->jabatan,
            ]);
            $team = Team::create([
                'nama_team'   => $request->nama_team,
                'invite_code' => Team::generateInviteCode($request->nama_team),
                'leader_id'   => $user->id,
            ]);
            $user->update(['team_id' => $team->id]);

        } elseif ($tipe === 'member') {
            $team = Team::where('invite_code', strtoupper($request->invite_code))->first();
            if (! $team) {
                return response()->json([
                    'message' => 'Kode invite tidak valid.',
                    'errors'  => ['invite_code' => ['Kode invite tidak ditemukan.']],
                ], 422);
            }
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Member',
                'team_id'  => $team->id,
            ]);

        } else {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Personal',
            ]);
        }

        // Buat token Sanctum untuk langsung login
        $token = $user->createToken('tasq-app')->plainTextToken;

        return response()->json([
            'message' => 'Registrasi berhasil!',
            'token'   => $token,
            'user'    => $this->formatUser($user->load('team')),
        ], 201);
    }

    // ─── Login ───────────────────────────────────────────────

    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::attempt($request->only('email', 'password'))) {
            return response()->json([
                'message' => 'Email atau password salah.',
                'errors'  => ['email' => ['Kredensial tidak cocok.']],
            ], 401);
        }

        $user  = Auth::user();
        // Hapus token lama supaya tidak numpuk
        $user->tokens()->delete();
        $token = $user->createToken('tasq-app')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil!',
            'token'   => $token,
            'user'    => $this->formatUser($user->load('team')),
        ]);
    }

    // ─── Logout ──────────────────────────────────────────────

    public function logout(Request $request): JsonResponse
    {
        // Hapus hanya token yang dipakai saat ini
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logout berhasil.']);
    }

    // ─── Me (cek user aktif) ─────────────────────────────────

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUser($request->user()->load('team')),
        ]);
    }

    // ─── Cek kode invite ─────────────────────────────────────

    public function checkInviteCode(string $code): JsonResponse
    {
        $team = Team::where('invite_code', strtoupper($code))->first();
        if (! $team) {
            return response()->json(['valid' => false, 'message' => 'Kode tidak ditemukan.'], 404);
        }
        return response()->json([
            'valid'      => true,
            'team_name'  => $team->nama_team,
            'invite_code'=> $team->invite_code,
        ]);
    }

    // ─── Helper format user ──────────────────────────────────

    private function formatUser(User $user): array
    {
        return [
            'id'       => $user->id,
            'name'     => $user->name,
            'email'    => $user->email,
            'role'     => $user->role,
            'jabatan'  => $user->jabatan,
            'team_id'  => $user->team_id,
            'team_name'=> $user->team?->nama_team,
            'invite_code' => $user->team?->invite_code,
        ];
    }
}