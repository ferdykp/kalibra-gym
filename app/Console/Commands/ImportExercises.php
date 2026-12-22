<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\DownloadExerciseImages;
use App\Models\Exercise;
use App\Models\ExerciseImage;
use App\Models\ExerciseSource;
use App\Models\Muscle;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class ImportExercises extends Command
{
    protected $signature = 'gym:import-exercises
        {--path=database/seed-data/free-exercise-db/exercises.json}
        {--sha=}
        {--images=active : active|all|none}';

    protected $description = 'Impor free-exercise-db (idempoten)';

    private const LEVELS = ['beginner' => 1, 'intermediate' => 2, 'expert' => 3];

    private const EQUIPMENT_LABELS = [
        'body only' => 'Tanpa alat', 'machine' => 'Mesin', 'cable' => 'Kabel', 'dumbbell' => 'Dumbbell',
        'barbell' => 'Barbell', 'e-z curl bar' => 'Barbell', 'kettlebells' => 'Kettlebell', 'bands' => 'Band',
    ];

    public function handle(): int
    {
        $mode = (string) $this->option('images');
        if (! in_array($mode, ['active', 'all', 'none'], true)) {
            $this->error('--images harus active, all, atau none');

            return self::FAILURE;
        }
        $path = (string) $this->option('path');
        $path = str_starts_with($path, '/') ? $path : base_path($path);
        if (! is_file($path)) {
            $this->error("File tidak ditemukan: {$path}");

            return self::FAILURE;
        }
        /** @var list<array<string, mixed>> $items */
        $items = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);

        $source = ExerciseSource::updateOrCreate(['name' => 'free-exercise-db'], [
            'url' => 'https://github.com/yuhonas/free-exercise-db', 'license' => 'Unlicense',
            'commit_sha' => $this->option('sha') ?: null, 'imported_at' => now(), 'exercise_count' => count($items),
        ]);
        $muscles = Muscle::pluck('id', 'code');
        $stats = ['created' => 0, 'updated' => 0, 'deactivated' => 0, 'images' => 0];

        DB::transaction(function () use ($items, $source, $muscles, &$stats) {
            foreach ($items as $item) {
                $exercise = Exercise::where('exercise_source_id', $source->id)->where('source_ref', $item['id'])->first();
                $data = [
                    'name_en' => $item['name'],
                    'category' => $item['category'],
                    'level' => self::LEVELS[$item['level']] ?? 1,
                    'force' => $item['force'] ?? null,
                    'mechanic' => $item['mechanic'] ?? null,
                    'equipment_category' => self::EQUIPMENT_LABELS[$item['equipment'] ?? ''] ?? 'Lainnya',
                    'instructions_en' => $item['instructions'] ?? [],
                    'is_active' => true,
                ];
                if ($exercise) {
                    $exercise->update($data);
                    $stats['updated']++;
                } else {
                    $exercise = Exercise::create($data + [
                        'exercise_source_id' => $source->id, 'source_ref' => $item['id'], 'slug' => $this->uniqueSlug($item['name']),
                    ]);
                    $stats['created']++;
                }
                $exercise->muscles()->detach();
                foreach (['primary' => 'primaryMuscles', 'secondary' => 'secondaryMuscles'] as $role => $key) {
                    foreach ($item[$key] ?? [] as $code) {
                        if (isset($muscles[$code])) {
                            $exercise->muscles()->attach($muscles[$code], ['role' => $role]);
                        }
                    }
                }
                foreach ($item['images'] ?? [] as $pos => $img) {
                    $exercise->images()->updateOrCreate(['position' => $pos], ['source_path' => $img]);
                }
            }
            $stats['deactivated'] = Exercise::where('exercise_source_id', $source->id)
                ->whereNotIn('source_ref', array_column($items, 'id'))->where('is_active', true)->update(['is_active' => false]);
        });

        // Gambar yang sudah pernah diunduh (mis. setelah migrate:fresh) langsung ditautkan tanpa mengunduh ulang.
        $stats['images'] += $this->linkExisting($source->id);

        if ($mode !== 'none') {
            $query = Exercise::where('exercise_source_id', $source->id)->where('is_active', true);
            if ($mode === 'active') {
                $query->whereIn('source_ref', $this->activeRefs());
                foreach ($query->pluck('id') as $id) {
                    $stats['images'] += (new DownloadExerciseImages($id))->handle();
                }
            } else {
                foreach ($query->pluck('id') as $id) {
                    DownloadExerciseImages::dispatch($id);
                }
                $this->info('Job unduh gambar dikirim ke antrean.');
            }
        }

        $this->info(sprintf('Dibuat %d, diperbarui %d, dinonaktifkan %d, gambar diunduh %d', $stats['created'], $stats['updated'], $stats['deactivated'], $stats['images']));

        return self::SUCCESS;
    }

    /** @return list<string> */
    private function activeRefs(): array
    {
        $file = database_path('seed-data/slot_candidates.json');

        return is_file($file) ? array_column(json_decode((string) file_get_contents($file), true), 'source_id') : [];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'exercise';
        $slug = $base;
        for ($i = 2; Exercise::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    private function linkExisting(int $sourceId): int
    {
        $disk = Storage::disk('public');
        $linked = 0;
        ExerciseImage::whereNull('path')
            ->whereHas('exercise', fn ($q) => $q->where('exercise_source_id', $sourceId))
            ->with('exercise:id,source_ref')->chunkById(500, function ($images) use ($disk, &$linked) {
                foreach ($images as $image) {
                    $target = "exercises/{$image->exercise->source_ref}/{$image->position}.jpg";
                    if ($disk->exists($target)) {
                        $image->update(['path' => $target]);
                        $linked++;
                    }
                }
            });

        return $linked;
    }
}
