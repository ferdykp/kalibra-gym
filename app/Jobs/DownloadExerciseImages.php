<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Exercise;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

final class DownloadExerciseImages implements ShouldQueue
{
    use Dispatchable, Queueable;

    public const RAW_URL = 'https://raw.githubusercontent.com/yuhonas/free-exercise-db/main/exercises/';

    public function __construct(public int $exerciseId) {}

    /** @return int jumlah gambar yang berhasil diunduh */
    public function handle(): int
    {
        $exercise = Exercise::with('images')->findOrFail($this->exerciseId);
        $count = 0;
        foreach ($exercise->images as $image) {
            $target = "exercises/{$exercise->source_ref}/{$image->position}.jpg";
            if ($image->path !== null && Storage::disk('public')->exists($image->path)) {
                continue;
            }
            $response = Http::timeout(20)->get(self::RAW_URL.str_replace('%2F', '/', rawurlencode($image->source_path)));
            if ($response->successful()) {
                Storage::disk('public')->put($target, $response->body());
                $image->update(['path' => $target]);
                $count++;
            }
        }

        return $count;
    }
}
