<?php

declare(strict_types=1);

namespace App\Domain\Program\Actions;

use App\Domain\Program\InsufficientEquipment;
use App\Domain\Program\Queries\CandidateCatalog;
use App\Domain\Training\Data\Goal;
use App\Domain\Training\Rules\DeloadPolicy;
use App\Domain\Training\Rules\ExerciseSelector;
use App\Domain\Training\Rules\ExperiencePlan;
use App\Domain\Training\Rules\PhaseCalculator;
use App\Domain\Training\Rules\ProgramShape;
use App\Models\MovementSlot;
use App\Models\Program;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\DB;

/** GEN-01..05, STR-04, EXP-01..04. Program mulai di fase awal sesuai pengalaman; slot 6 dan upgrade masuk saat pergantian fase. */
final class CreateProgram
{
    public const GENERATOR_VERSION = '2026.12.1';

    public function __construct(
        private PhaseCalculator $phases,
        private ExerciseSelector $selector,
        private ProgramShape $shape,
        private CandidateCatalog $catalog,
        private ReconcileProgram $reconcile,
        private ExperiencePlan $experience,
        private DeloadPolicy $deload,
    ) {}

    public function handle(User $user, UserProfile $profile): Program
    {
        Goal::from((string) $profile->goal);
        $owned = $user->equipment()->pluck('code')->all();
        $avoided = $user->exercisePreferences()->where('status', 'avoid')->pluck('exercise_id')->all();

        $level = (string) ($profile->experience ?? 'none');
        $phase = $this->experience->startPhase($level);
        $split = $this->experience->split($level, (int) $profile->days_per_week);
        $slots = $this->startSlots($split, $phase);
        $bySlot = array_filter($this->catalog->bySlotCode(), fn ($_, $code) => $code !== 'CARDIO' && in_array($code, $slots, true), ARRAY_FILTER_USE_BOTH);
        $chosen = array_map(fn (array $views) => $this->selector->select($views, $owned, $avoided, $phase), $bySlot);
        $result = $this->shape->validate($chosen, $bySlot, ExperiencePlan::slotPrefixes($split));
        if (! $result->ok) {
            throw new InsufficientEquipment($result->emptySlots, $result->suggestedEquipment);
        }

        $deloadEvery = $this->deload->everyWeeks($level);

        return DB::transaction(function () use ($user, $profile, $phase, $split, $deloadEvery) {
            $user->programs()->where('status', 'active')->update(['status' => 'archived']);
            $program = Program::create([
                'user_id' => $user->id, 'status' => 'active', 'goal' => $profile->goal, 'days_per_week' => $profile->days_per_week,
                'session_minutes' => $profile->session_minutes, 'generator_version' => self::GENERATOR_VERSION, 'split' => $split, 'deload_every' => $deloadEvery,
                'phase_boundaries' => $this->phases->boundaries((int) $profile->days_per_week, $phase), 'current_phase' => $phase, 'phase_announced' => $phase, 'started_at' => now(),
            ]);
            $program->setRelation('user', $user);
            $this->reconcile->handle($program);

            return $program;
        });
    }

    /** @return list<string> slot aktif di fase awal untuk split ini */
    private function startSlots(string $split, int $phase): array
    {
        return MovementSlot::where('split', $split)->where('min_phase', '<=', $phase)->pluck('code')->all();
    }
}
