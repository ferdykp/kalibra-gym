<?php

declare(strict_types=1);

use App\Domain\Training\Data\TrainingConfig;

function trainingConfig(): TrainingConfig
{
    return TrainingConfig::fromArray(require __DIR__.'/../../../config/training.php');
}

/** @return array<string, mixed> */
function vector(string $name): array
{
    return json_decode((string) file_get_contents(__DIR__."/../../fixtures/{$name}.json"), true, 512, JSON_THROW_ON_ERROR);
}
