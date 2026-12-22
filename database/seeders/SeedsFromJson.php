<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Exercise;
use RuntimeException;

trait SeedsFromJson
{
    /** @return list<array<string, mixed>> */
    protected function json(string $file): array
    {
        return json_decode((string) file_get_contents(database_path("seed-data/{$file}")), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function exerciseIdByRef(string $ref, string $context): int
    {
        $id = Exercise::where('source_ref', $ref)->value('id');

        return $id ?? throw new RuntimeException("{$context}: exercise dengan source_ref '{$ref}' tidak ditemukan. Jalankan gym:import-exercises dulu.");
    }
}
