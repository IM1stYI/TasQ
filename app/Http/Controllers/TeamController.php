<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeamController extends Controller
{
    /**
     * GET /team
     * Halaman detail tim. Hanya user dengan team_id yang bisa akses.
     */
    public function index()
    {
        $user = Auth::user();

        if (! $user->team_id) {
            return redirect()->route('dashboard')
                ->withErrors(['team' => 'Anda tidak tergabung dalam tim apapun.']);
        }

        $team    = Team::with('members', 'leader')->findOrFail($user->team_id);
        $tasks   = $team->tasks()->with('assignee')->latest()->take(10)->get();

        return view('team.index', compact('team', 'tasks'));
    }

    /**
     * POST /team/regenerate-code
     * Generate ulang kode invite. Hanya Leader.
     */
    public function regenerateCode()
    {
        $user = Auth::user();

        if (! $user->isLeader()) {
            abort(403, 'Hanya Leader yang dapat mengubah kode invite.');
        }

        $team              = $user->ownedTeam;
        $team->invite_code = Team::generateInviteCode($team->nama_team);
        $team->save();

        return back()->with('success', 'Kode invite berhasil diperbarui: ' . $team->invite_code);
    }

    /**
     * DELETE /team/members/{user}
     * Keluarkan member dari tim. Hanya Leader.
     */
    public function removeMember(User $member)
    {
        $user = Auth::user();

        if (! $user->isLeader()) {
            abort(403);
        }

        if ($member->team_id !== $user->team_id) {
            abort(404);
        }

        if ($member->id === $user->id) {
            return back()->withErrors(['member' => 'Leader tidak bisa mengeluarkan diri sendiri.']);
        }

        $member->update(['team_id' => null, 'role' => 'Personal']);

        return back()->with('success', $member->name . ' berhasil dikeluarkan dari tim.');
    }
}
