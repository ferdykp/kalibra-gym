<?php

declare(strict_types=1);

namespace App\Domain\Program\Queries;

use App\Models\Program;
use App\Models\User;
use App\Models\WorkoutSession;
use Carbon\CarbonImmutable;

/**
 * Jadwal tampilan minggu ini dari hari latihan pilihan pengguna. Tidak mengubah logika:
 * sesi berikutnya tetap ditentukan oleh urutan (STR-03), hari hanya membantu "kapan latihan".
 */
final class WeekSchedule
{
    /** @return list<int> hari ISO default bila pengguna belum memilih */
    public static function defaultDays(int $perWeek): array
    {
        return match (true) {
            $perWeek >= 6 => [1, 2, 3, 4, 5, 6],
            $perWeek === 5 => [1, 2, 3, 5, 6],
            $perWeek === 4 => [1, 2, 4, 5],
            $perWeek === 3 => [1, 3, 5],
            default => [2, 5],
        };
    }

    /**
     * @return array{days: list<array{iso: int, label: string, date: string, ymd: string, today: bool, planned: bool, done: bool, partial: bool}>, today_planned: bool, today_done: bool, next_label: ?string}
     */
    public function build(User $user, Program $program, ?CarbonImmutable $now = null): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $now = ($now ?? CarbonImmutable::now())->setTimezone($tz);
        $planned = $this->plannedDays($user, $program);
        $monday = $now->startOfWeek();
        $db = config('app.timezone');

        $sessions = WorkoutSession::where('user_id', $user->id)->where('program_id', $program->id)->where('kind', 'program')->whereIn('status', ['finished', 'auto_finished'])
            ->whereBetween('started_at', [$monday->setTimezone($db), $monday->addWeek()->setTimezone($db)])->get()
            ->groupBy(fn (WorkoutSession $s) => CarbonImmutable::instance($s->started_at)->setTimezone($tz)->isoWeekday());

        $labels = __('program.weekdays_short');
        $days = [];
        for ($i = 1; $i <= 7; $i++) {
            $date = $monday->addDays($i - 1);
            $onDay = $sessions[$i] ?? collect();
            $days[] = [
                'iso' => $i, 'label' => $labels[$i], 'date' => $date->format('j'), 'ymd' => $date->toDateString(), 'today' => $date->isSameDay($now),
                'planned' => in_array($i, $planned, true), 'done' => $onDay->contains('counted', true), 'partial' => $onDay->isNotEmpty() && ! $onDay->contains('counted', true),
            ];
        }
        $today = $days[$now->isoWeekday() - 1];

        return [
            'days' => $days,
            'today_planned' => $today['planned'],
            'today_done' => $today['done'] || $today['partial'],
            'next_label' => $this->nextLabel($planned, $now, $today['planned'] && ! ($today['done'] || $today['partial'])),
        ];
    }

    /** @return list<int> */
    public function plannedDays(User $user, Program $program): array
    {
        $days = array_map('intval', (array) ($user->profile->training_days ?? []));

        return $days !== [] ? $days : self::defaultDays($program->days_per_week);
    }

    /** Hari latihan terdekat mulai hari ini (atau besok bila hari ini sudah latihan). */
    public function nextDay(User $user, Program $program, ?CarbonImmutable $from = null): CarbonImmutable
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $d = ($from ?? CarbonImmutable::now())->setTimezone($tz)->startOfDay();
        $planned = $this->plannedDays($user, $program);
        for ($i = 0; $i < 7; $i++) {
            if (in_array($d->addDays($i)->isoWeekday(), $planned, true)) {
                return $d->addDays($i);
            }
        }

        return $d;
    }

    /**
     * Beberapa hari latihan berikutnya beserta latihan yang jatuh di hari itu. Tampilan saja:
     * urutan tetap dari next_sequence_no (STR-03); hari yang terlewat menggeser, bukan melompati.
     *
     * @return list<array{date: CarbonImmutable, label: string, type: string, today: bool}>
     */
    public function upcoming(User $user, Program $program, int $count = 4, ?CarbonImmutable $now = null): array
    {
        $tz = $user->profile->timezone ?? 'Asia/Jakarta';
        $now = ($now ?? CarbonImmutable::now())->setTimezone($tz);
        $db = config('app.timezone');
        $trainedToday = WorkoutSession::where('user_id', $user->id)->where('program_id', $program->id)->where('kind', 'program')->whereIn('status', ['finished', 'auto_finished'])
            ->whereBetween('started_at', [$now->startOfDay()->setTimezone($db), $now->endOfDay()->setTimezone($db)])->exists();
        $planned = $this->plannedDays($user, $program);
        $d = $now->startOfDay()->addDays($trainedToday ? 1 : 0);
        $seq = $program->next_sequence_no;
        $out = [];
        for ($i = 0; $i < 21 && count($out) < $count; $i++, $d = $d->addDay()) {
            if (! in_array($d->isoWeekday(), $planned, true)) {
                continue;
            }
            $diff = (int) $now->startOfDay()->diffInDays($d);
            $out[] = [
                'date' => $d, 'today' => $diff === 0, 'type' => $program->typeFor($seq),
                'label' => match ($diff) {
                    0 => __('program.schedule.today'), 1 => __('program.schedule.tomorrow'), default => __('program.weekdays')[$d->isoWeekday()]
                },
            ];
            $seq++;
        }

        return $out;
    }

    /** @param list<int> $planned */
    private function nextLabel(array $planned, CarbonImmutable $now, bool $todayOpen): ?string
    {
        if ($todayOpen) {
            return __('program.schedule.today');
        }
        for ($i = 1; $i <= 7; $i++) {
            $d = $now->addDays($i);
            if (in_array($d->isoWeekday(), $planned, true)) {
                return $i === 1 ? __('program.schedule.tomorrow') : __('program.weekdays')[$d->isoWeekday()];
            }
        }

        return null;
    }
}
