<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Training\Actions\FinishSession;
use App\Models\Offer;
use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutSession;
use Illuminate\Support\Facades\DB;

/**
 * Ulang program dari awal: program lama diarsipkan (riwayat tetap tersimpan dan tetap terlihat di Progres),
 * lalu program baru dibuat dari profil sekarang (fase awal sesuai pengalaman, EXP-02). Sesi yang masih terbuka ditutup lebih dulu.
 */
final class RestartProgram
{
    public function __construct(private CreateProgram $create, private FinishSession $finish) {}

    public function handle(User $user): Program
    {
        return DB::transaction(function () use ($user) {
            foreach (WorkoutSession::where('user_id', $user->id)->where('status', 'in_progress')->get() as $open) {
                $this->finish->handle($open, auto: true);
            }
            Offer::where('user_id', $user->id)->where('status', 'open')->update(['status' => 'expired']);

            return $this->create->handle($user, $user->profile()->firstOrFail()); // mengarsipkan program aktif
        });
    }
}
