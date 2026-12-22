<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Training\Data\ConsistencyWeek;
use App\Domain\Training\Data\TrainingConfig;
use App\Domain\Training\Rules\ConsistencyPolicy;
use App\Models\Offer;
use App\Models\Program;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

/** ADJ-08 / ADJ-11. Terjadwal harian; maksimal satu penawaran per 14 hari. */
final class EvaluateConsistency extends Command
{
    protected $signature = 'gym:evaluate-consistency';

    protected $description = 'Tawarkan turun frekuensi/durasi bila konsistensi rendah dua minggu berturut-turut';

    public function handle(ConsistencyPolicy $policy, TrainingConfig $config): int
    {
        $offered = 0;
        foreach (Program::where('status', 'active')->with('user.profile')->get() as $program) {
            $tz = $program->user->profile->timezone ?? 'Asia/Jakarta';
            $today = CarbonImmutable::now($tz);
            $weeks = $this->lastWeeks($program, $today);
            $last = Offer::where('user_id', $program->user_id)->where('type', 'frequency_down')->latest('created_at')->first();
            $lastAt = $last ? CarbonImmutable::instance($last->created_at)->setTimezone($tz) : null;

            if (Offer::where('user_id', $program->user_id)->where('type', 'frequency_down')->where('status', 'open')->exists()
                || ! $policy->shouldOffer($weeks, $lastAt, $today)) {
                continue;
            }
            $proposal = $policy->proposal($program->days_per_week);
            Offer::create(['user_id' => $program->user_id, 'program_id' => $program->id, 'type' => $proposal->type, 'payload' => $proposal->payload, 'status' => 'open']);
            $offered++;
        }
        $this->info("Penawaran dibuat: {$offered}");

        return self::SUCCESS;
    }

    /** @return list<ConsistencyWeek> dua minggu kalender (Senin–Minggu) terakhir yang sudah selesai */
    private function lastWeeks(Program $program, CarbonImmutable $today): array
    {
        $started = CarbonImmutable::instance($program->started_at)->setTimezone($today->timezone)->startOfDay();
        $thisMonday = $today->startOfWeek();
        $weeks = [];
        foreach ([2, 1] as $back) {
            $start = $thisMonday->subWeeks($back);
            $counted = $program->user->workoutSessions()->where('program_id', $program->id)->where('counted', true)
                ->whereBetween('started_at', [$start->setTimezone(config('app.timezone')), $start->addWeek()->setTimezone(config('app.timezone'))])->count();
            // ADJ-11: minggu tempat program dimulai (tidak penuh atau minggu pertama) tidak dievaluasi
            $weeks[] = new ConsistencyWeek($start, $program->days_per_week, $counted, $start->gt($started));
        }

        return $weeks;
    }
}
