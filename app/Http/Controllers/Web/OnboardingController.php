<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Profile\Actions\CompleteOnboarding;
use App\Domain\Profile\Data\OnboardingData;
use App\Domain\Program\InsufficientEquipment;
use App\Http\Controllers\Controller;
use App\Http\Requests\OnboardingRequest;
use App\Models\Equipment;
use App\Models\MovementSlot;
use App\Models\SlotCandidate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class OnboardingController extends Controller
{
    public function disclaimer(Request $request): View|RedirectResponse
    {
        return $request->user()->profile?->disclaimer_accepted_at ? redirect()->route('onboarding.show') : view('onboarding.disclaimer');
    }

    public function accept(Request $request): RedirectResponse
    {
        $request->user()->profile()->updateOrCreate([], ['disclaimer_accepted_at' => now()]);

        return redirect()->route('onboarding.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $profile = $request->user()->profile;
        if ($profile?->disclaimer_accepted_at === null) {
            return redirect()->route('disclaimer.show');
        }
        if ($profile->onboarded_at !== null) {
            return redirect()->route('dashboard');
        }

        $groupOf = ['knee_dominant' => 'legs', 'hip_light' => 'legs', 'hinge' => 'legs', 'leg_secondary' => 'legs',
            'horizontal_push' => 'push', 'vertical_push' => 'push', 'vertical_pull' => 'pull', 'horizontal_pull' => 'pull',
            'core' => 'core', 'accessory' => 'core'];
        $avoid = SlotCandidate::with(['exercise', 'slot'])->get()->filter(fn ($c) => isset($groupOf[$c->slot->pattern]))
            ->groupBy(fn ($c) => $groupOf[$c->slot->pattern])
            ->map(fn ($g) => $g->map(fn ($c) => ['id' => $c->exercise_id, 'name' => $c->exercise->displayName()])->unique('id')->sortBy('name')->values());
        $avoid = collect(['legs', 'push', 'pull', 'core'])->mapWithKeys(fn ($k) => [$k => $avoid[$k] ?? collect()])->all();

        return view('onboarding.show', [
            'equipment' => Equipment::orderBy('sort')->get()->groupBy('group'),
            'commonIds' => Equipment::where('default_common', true)->pluck('id'),
            'avoidGroups' => $avoid,
        ]);
    }

    public function store(OnboardingRequest $request, CompleteOnboarding $action): RedirectResponse
    {
        $v = $request->validated();
        try {
            $action->handle($request->user(), new OnboardingData(
                $v['goal'], (int) $v['days'], (int) $v['minutes'], array_map('intval', $v['equipment']), array_map('intval', $v['avoid'] ?? []),
                isset($v['birth_year']) ? (int) $v['birth_year'] : null, isset($v['height_cm']) ? (int) $v['height_cm'] : null,
                isset($v['weight_kg']) ? (float) $v['weight_kg'] : null,
                array_map('intval', $v['training_days'] ?? []),
            ));
        } catch (InsufficientEquipment $e) {
            $slots = MovementSlot::whereIn('code', $e->emptySlots)->pluck('name_id')->unique()->implode(', ');
            $names = Equipment::whereIn('code', $e->suggestedEquipment)->pluck('name_id')->implode(', ');

            return back()->withInput()->with('equipment_error', __('onboarding.insufficient_body', ['slots' => $slots, 'equipment' => $names]));
        }

        return redirect()->route('program.summary');
    }
}
