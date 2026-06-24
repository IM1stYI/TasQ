<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Team;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    /**
     * GET /api/team
     * Info tim + daftar anggota. Kode invite hanya tampil untuk Leader.
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->team_id) {
            return response()->json(['message' => 'Anda tidak tergabung dalam tim.'], 404);
        }

        $team    = Team::with(['members', 'leader'])->findOrFail($user->team_id);
        $members = $team->members->map(fn($m) => [
            'id'      => $m->id,
            'name'    => $m->name,
            'email'   => $m->email,
            'role'    => $m->role,
            'jabatan' => $m->jabatan,
        ]);

        return response()->json([
            'team' => [
                'id'           => $team->id,
                'nama_team'    => $team->nama_team,
                'invite_code'  => $user->isLeader() ? $team->invite_code : null,
                'invite_link'  => $user->isLeader() ? $team->invite_link : null,
                'leader_name'  => $team->leader?->name,
                'member_count' => $members->count(),
            ],
            'members' => $members,
        ]);
    }

    /**
     * POST /api/team/regenerate-code
     * Buat ulang kode invite. Hanya Leader.
     */
    public function regenerateCode(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user->isLeader()) {
            return response()->json(['message' => 'Hanya Leader yang bisa mengubah kode invite.'], 403);
        }

        $team              = $user->ownedTeam;
        $team->invite_code = Team::generateInviteCode($team->nama_team);
        $team->save();

        return response()->json([
            'message'     => 'Kode invite berhasil diperbarui.',
            'invite_code' => $team->invite_code,
            'invite_link' => $team->invite_link,
        ]);
    }

    /**
     * DELETE /api/team/members/{user}
     * Keluarkan member dari tim. Hanya Leader.
     */
    public function removeMember(Request $request, User $member): JsonResponse
    {
        $user = $request->user();

        if (!$user->isLeader()) {
            return response()->json(['message' => 'Hanya Leader yang bisa mengeluarkan anggota.'], 403);
        }
        if ($member->team_id !== $user->team_id) {
            return response()->json(['message' => 'Anggota tidak ditemukan di tim ini.'], 404);
        }
        if ($member->id === $user->id) {
            return response()->json(['message' => 'Leader tidak bisa mengeluarkan diri sendiri.'], 422);
        }

        $member->update(['team_id' => null, 'role' => 'Personal']);

        return response()->json(['message' => "{$member->name} berhasil dikeluarkan dari tim."]);
    }
}
