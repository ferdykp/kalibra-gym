<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum Reserve: string
{
    case SixPlus = '6_plus';
    case FourPlus = '4_plus';
    case TwoThree = '2_3';
    case ZeroOne = '0_1';
}
