<?php

namespace App\Console\Commands;

use App\Http\Controllers\TaskController;
use Illuminate\Console\Command;

class AutoDeleteCompletedTasks extends Command
{
    protected $signature   = 'tasks:auto-delete';
    protected $description = 'Hapus permanen tugas yang sudah melewati batas auto-delete';

    public function handle(): int
    {
        $count = TaskController::runAutoDelete();
        $this->info("Auto-delete selesai: {$count} tugas dihapus.");
        return Command::SUCCESS;
    }
}
