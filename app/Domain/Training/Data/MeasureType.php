<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum MeasureType: string
{
    case WeightReps = 'weight_reps';
    case BodyweightReps = 'bodyweight_reps';
    case Time = 'time';
    case Cardio = 'cardio';
}
