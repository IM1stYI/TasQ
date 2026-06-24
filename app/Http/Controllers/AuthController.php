<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // ─── Register ────────────────────────────────────────────

    /**
     * GET /register
     * Tampilkan form registrasi.
     */
    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * POST /register
     * Proses registrasi: Personal, Leader (buat tim baru), Member (gabung via kode).
     */
    public function register(Request $request)
    {
        // Validasi dasar
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
            'tipe'     => 'required|in:personal,leader,member',
        ]);

        $tipe = $request->tipe;
        $teamId = null;

        if ($tipe === 'leader') {
            // Leader: buat tim baru
            $request->validate([
                'nama_team' => 'required|string|max:100',
                'jabatan'   => 'required|string|max:100',
            ]);

            // Buat user Leader dulu (tanpa team_id)
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Leader',
                'jabatan'  => $request->jabatan,
            ]);

            // Buat tim dengan leader_id = user yang baru dibuat
            $team = Team::create([
                'nama_team'   => $request->nama_team,
                'invite_code' => Team::generateInviteCode($request->nama_team),
                'leader_id'   => $user->id,
            ]);

            // Update team_id pada user
            $user->update(['team_id' => $team->id]);

        } elseif ($tipe === 'member') {
            // Member: gabung via kode invite
            $request->validate([
                'invite_code' => 'required|string',
            ]);

            $team = Team::where('invite_code', strtoupper($request->invite_code))->first();

            if (! $team) {
                throw ValidationException::withMessages([
                    'invite_code' => 'Kode invite tidak valid atau tidak ditemukan.',
                ]);
            }

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Member',
                'team_id'  => $team->id,
            ]);

        } else {
            // Personal
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'role'     => 'Personal',
            ]);
        }

        // Login otomatis setelah register
        Auth::login($user);

        return redirect()->route('dashboard')
            ->with('success', 'Akun berhasil dibuat! Selamat datang, ' . $user->name . '.');
    }

    // ─── Login ───────────────────────────────────────────────

    /**
     * GET /login
     * Tampilkan form login.
     */
    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * POST /login
     * Autentikasi user dengan email + password dari database.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');
        $remember    = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    // ─── Logout ──────────────────────────────────────────────

    /**
     * POST /logout
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    // ─── Join via Link ───────────────────────────────────────

    /**
     * GET /join/{code}
     * Redirect ke halaman register dengan kode invite terisi otomatis.
     */
    public function joinViaLink(string $code)
    {
        $team = Team::where('invite_code', strtoupper($code))->firstOrFail();

        return view('auth.register', [
            'prefillCode' => $team->invite_code,
            'teamName'    => $team->nama_team,
        ]);
    }
}
