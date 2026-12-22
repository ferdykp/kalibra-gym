<?php

declare(strict_types=1);

namespace App\Domain\Training\Actions;

use App\Domain\Program\Actions\SwapExercise;
use App\Domain\Program\Actions\UpdateSchedule;
use App\Models\Offer;
use App\Models\Program;
use App\Models\ProgramExercise;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** US-08. Perubahan yang mengganti exercise atau jadwal selalu ditawarkan dan hanya berlaku bila diterima (P-06). */
final class RespondToOffer
{
    public function __construct(private SwapExercise $swap, private UpdateSchedule $schedule) {}

    public function handle(Offer $offer, bool $accept, ?int $exerciseId = null): Offer
    {
        if ($offer->status !== 'open') {
            return $offer;
        }

        return DB::transaction(function () use ($offer, $accept, $exerciseId) {
            if ($accept) {
                $program = $offer->program()->with('user')->firstOrFail();
                match ($offer->type) {
                    'phase_upgrade' => $this->swapTo($offer, (int) $offer->payload['to']),
                    'swap_after_reset', 'bodyweight_upgrade', 'accessory_rotate' => $this->swapTo($offer, $this->choose($offer, $exerciseId)),
                    'frequency_down' => $this->frequency($offer, $program),
                    default => throw new InvalidArgumentException("Unknown offer type: {$offer->type}"),
                };
            }
            $offer->update(['status' => $accept ? 'accepted' : 'declined', 'responded_at' => now()]);

            return $offer;
        });
    }

    private function choose(Offer $offer, ?int $exerciseId): int
    {
        $options = $offer->payload['alternatives'] ?? [];
        $exerciseId ??= $options[0] ?? null;
        in_array($exerciseId, $options, true) || throw new InvalidArgumentException('Choice is not part of this offer');

        return (int) $exerciseId;
    }

    private function swapTo(Offer $offer, int $exerciseId): void
    {
        $pe = ProgramExercise::with('program.user')->findOrFail($offer->program_exercise_id);
        $this->swap->handle($pe, $exerciseId);
    }

    private function frequency(Offer $offer, Program $program): void
    {
        if (isset($offer->payload['to'])) {
            $this->schedule->handle($program, (int) $offer->payload['to']);

            return;
        }
        $this->schedule->handle($program, null, max(30, $program->session_minutes - 15));
    }
}
