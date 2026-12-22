<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

final readonly class LoggedSet
{
    public function __construct(
        public int $reps,
        public ?Reserve $reserve = null,
        public bool $techniqueFlag = false,
        public Discomfort $discomfort = Discomfort::None,
    ) {}

    /** @param array{reps: int, reserve?: ?string, technique_flag?: bool, discomfort?: string} $a */
    public static function fromArray(array $a): self
    {
        return new self(
            $a['reps'],
            isset($a['reserve']) ? Reserve::from($a['reserve']) : null,
            (bool) ($a['technique_flag'] ?? false),
            Discomfort::from($a['discomfort'] ?? 'none'),
        );
    }
}
