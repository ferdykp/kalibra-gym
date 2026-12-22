<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Models\SetLog;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan sesi yang baru dimulai (misalnya salah tekan "Mulai latihan"): sesi dihapus seolah tidak pernah ada,
 * urutan A/B tidak bergeser. Hanya boleh kalau belum ada data: tanpa set (kalibrasi/kerja), tanpa exercise yang
 * dilewati/diganti, dan tanpa beban hasil kalibrasi — supaya tidak ada perubahan program yang tertinggal.
 */
final class CancelSession
{
    public function handle(WorkoutSession $session): void
    {
        DB::transaction(function () use ($session) {
            $session = WorkoutSession::whereKey($session->id)->lockForUpdate()->firstOrFail();
            if ($session->status !== 'in_progress') {
                throw ValidationException::withMessages(['session' => 'Sesi yang sudah selesai tidak bisa dibatalkan.']);
            }
            $hasData = SetLog::whereIn('session_exercise_id', $session->exercises()->select('id'))->exists()
                || $session->exercises()->where(fn ($q) => $q->where('status', '!=', 'pending')->orWhereNotNull('calibrated_weight_kg'))->exists();
            if ($hasData) {
                throw ValidationException::withMessages(['session' => 'Sesi ini sudah punya data. Gunakan "Akhiri dan simpan".']);
            }
            $session->delete(); // exercise, set, dan catatan op ikut terhapus (cascade)
        });
    }
}
