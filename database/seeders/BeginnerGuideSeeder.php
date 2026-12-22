<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\BeginnerGuide;
use Illuminate\Database\Seeder;

final class BeginnerGuideSeeder extends Seeder
{
    use SeedsFromJson;

    public function run(): void
    {
        foreach ($this->json('beginner_guides.json') as $row) {
            $exerciseId = $this->exerciseIdByRef($row['source_id'], 'panduan');
            BeginnerGuide::updateOrCreate(['exercise_id' => $exerciseId], collect($row)->except('source_id')->all() + ['published_at' => now()]);
        }
    }
}
