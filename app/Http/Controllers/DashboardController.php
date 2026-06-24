<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    /**
     * GET /dashboard
     * Ringkasan statistik + tugas prioritas teratas.
     */
    public function index()
    {
        $user = Auth::user();

        $allTasks   = Task::forUser($user)->with(['creator', 'assignee', 'attachments'])->get();
        $completed  = $allTasks->where('status', 'selesai');
        $pending    = $allTasks->where('status', 'belum_selesai');
        $overdue    = $pending->filter(fn ($t) => $t->is_overdue);

        // 5 tugas paling penting untuk ditampilkan di home
        $topTasks = $pending->sortBy([
            fn ($a, $b) => ($b->is_overdue <=> $a->is_overdue),
            fn ($a, $b) => ($a->priority_value <=> $b->priority_value),
        ])->take(5);

        return view('dashboard', [
            'totalTasks'    => $allTasks->count(),
            'completedCount'=> $completed->count(),
            'overdueCount'  => $overdue->count(),
            'progress'      => $allTasks->count()
                                ? round($completed->count() / $allTasks->count() * 100)
                                : 0,
            'topTasks'      => $topTasks,
            'team'          => $user->team,
        ]);
    }
}
