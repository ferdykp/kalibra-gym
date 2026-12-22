<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Program\Queries\ProgramOverview;
use App\Domain\Training\Rules\SessionSequencer;
use App\Http\Controllers\Controller;
use App\Models\Exercise;
use App\Models\Offer;
use App\Models\User;
use App\Models\WorkoutSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HomeController extends Controller
{
    /** @return list<array<string, mixed>> */
    private function offers(User $user): array
    {
        $names = fn (array $ids) => Exercise::whereIn('id', $ids)->get()->keyBy('id');
        $out = [];
        foreach (Offer::where('user_id', $user->id)->where('status', 'open')->with('programExercise.exercise')->latest()->get() as $o) {
            $p = $o->payload;
            $alts = collect($names($p['alternatives'] ?? []))->map(fn ($e) => ['id' => $e->id, 'name' => $e->displayName()])->values()->all();
            $key = $o->type === 'frequency_down' && isset($p['shorter_duration']) ? 'duration_down' : $o->type;
            $text = match ($o->type) {
                'phase_upgrade' => __('program.offers.phase_upgrade', ['new' => $names([$p['to']])[$p['to']]->displayName(), 'old' => $names([$p['from']])[$p['from']]->displayName()]),
                default => __('program.offers.'.$key, ['exercise' => $o->programExercise?->exercise->displayName() ?? '']),
            };
            $out[] = ['id' => $o->id, 'type' => $o->type, 'text' => $text, 'alternatives' => $alts];
        }

        return $out;
    }

    public function __invoke(Request $request, ProgramOverview $overview, SessionSequencer $sequencer): View
    {
        $program = $request->user()->activeProgram;
        $data = ['user' => $request->user(), 'program' => $program];

        if ($program !== null) {
            $data['openSession'] = WorkoutSession::where('user_id', $request->user()->id)->where('status', 'in_progress')->first();
            $type = $sequencer->typeFor($program->next_sequence_no);
            $data['offers'] = $this->offers($request->user());
            $data += [
                'type' => $type,
                'count' => $overview->exercises($program, $type)->count() + ($overview->cardio($program) ? 1 : 0),
                'minutes' => (int) round($overview->estimateSeconds($program, $type) / 60),
                'journey' => $overview->journey($program),
                'week' => ['planned' => $program->days_per_week, 'done' => 0],
            ];
        }

        return view('home', $data);
    }
}
