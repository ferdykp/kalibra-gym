<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// 06 §10 (zona waktu WIB). Backup harian 02:00 dijalankan lewat cron (deploy/backup.sh).
Schedule::command('gym:evaluate-consistency')->dailyAt('03:00')->timezone('Asia/Jakarta');
Schedule::command('gym:prune-sync-ops')->weeklyOn(0, '04:00')->timezone('Asia/Jakarta');
