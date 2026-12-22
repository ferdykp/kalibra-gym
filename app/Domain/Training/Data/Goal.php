<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum Goal: string
{
    case FatLoss = 'fat_loss';
    case Muscle = 'muscle';
    case Strength = 'strength';
    case Recomposition = 'recomposition';
    case General = 'general';
    case Endurance = 'endurance';
}
