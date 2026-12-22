<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

enum Discomfort: string
{
    case None = 'none';
    case Uncomfortable = 'uncomfortable';
    case Pain = 'pain';
}
