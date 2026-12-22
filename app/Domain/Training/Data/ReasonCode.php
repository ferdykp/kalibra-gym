<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum ReasonCode: string
{
    case WeightUp = 'weight_up';
    case RepsUp = 'reps_up';
    case BelowRange = 'below_range';
    case TechniqueHold = 'technique_hold';
    case Phase1Hold = 'phase1_hold';
    case EffortHold = 'effort_hold';
    case NotEvaluated = 'not_evaluated';
    case Reset = 'reset';
    case StallReset = 'stall_reset';
    case TooHeavy = 'too_heavy';
    case GapSmall = 'gap_small';
    case GapLarge = 'gap_large';
    case FrequencyCapped = 'frequency_capped';
    case SlotNoCandidate = 'slot_no_candidate';
    case SwapAfterReset = 'swap_after_reset';
    case BodyweightUpgrade = 'bodyweight_upgrade';
    case PhaseUpgrade = 'phase_upgrade';
    case FrequencyDown = 'frequency_down';
}
