<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\GlossaryTerm;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class GlossarySeeder extends Seeder
{
    use SeedsFromJson;

    public function run(): void
    {
        foreach ($this->json('glossary.json') as $row) {
            GlossaryTerm::updateOrCreate(['term' => $row['term']], ['slug' => Str::slug($row['term']), 'definition' => $row['definition']]);
        }
    }
}
