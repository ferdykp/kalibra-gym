<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneSyncOps extends Command
{
    protected $signature = 'gym:prune-sync-ops {--days=30}';

    protected $description = 'Hapus catatan op sinkron yang lebih tua dari N hari (06 §10)';

    public function handle(): int
    {
        $n = DB::table('session_sync_ops')->where('processed_at', '<', now()->subDays((int) $this->option('days')))->delete();
        $this->info("Dihapus: {$n}");

        return self::SUCCESS;
    }
}
