<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum LoadType: string
{
    case MachineStack = 'machine_stack';
    case Cable = 'cable';
    case Dumbbell = 'dumbbell';
    case Barbell = 'barbell';
}
