<?php

declare(strict_types=1);

namespace App\Domain\Training\Data;

/** Salinan terketik dari config/training.php (02 §9). Dimasukkan ke rule engine lewat konstruktor. */
final readonly class TrainingConfig
{
    /** @param array<string, mixed> $raw */
    private function __construct(public array $raw) {}

    /** @param array<string, mixed> $raw */
    public static function fromArray(array $raw): self
    {
        return new self($raw);
    }

    public function int(string $path): int
    {
        return (int) $this->get($path);
    }

    public function float(string $path): float
    {
        return (float) $this->get($path);
    }

    public function get(string $path): mixed
    {
        $v = $this->raw;
        foreach (explode('.', $path) as $key) {
            $v = is_array($v) && array_key_exists($key, $v) ? $v[$key] : throw new \OutOfBoundsException("Config training.{$path} is missing");
        }

        return $v;
    }

    /** @return list<int> */
    public function weekMultipliers(): array
    {
        /** @var list<int> */
        return $this->get('phase.week_multipliers');
    }
}
